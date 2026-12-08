<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Applicant;
use App\Models\AuditLog;
use App\Models\LoanFormDocument;
use App\Models\Payment;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    private const USER_ROLES = [
        'admin' => 'Administrator',
        'loan_officer' => 'Loan Officer',
        'credit_officer' => 'Credit Officer',
        'field_agent' => 'Field Agent',
    ];

    public function users()
    {
        $users = Admin::query()
            ->orderBy('role')
            ->orderBy('username')
            ->paginate(15);

        return view('admin.users.index', [
            'users' => $users,
            'roleLabels' => self::USER_ROLES,
        ]);
    }

    public function createUser()
    {
        return view('admin.users.form', [
            'account' => new Admin(),
            'roleLabels' => self::USER_ROLES,
            'isEditing' => false,
        ]);
    }

    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:admins,username'],
            'email' => ['required', 'email', 'max:255', 'unique:admins,email'],
            'role' => ['required', Rule::in(array_keys(self::USER_ROLES))],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $account = Admin::create($validated);
        app(AuditLogger::class)->record('user_account_created', 'admin', $account->id, [
            'role' => $account->role,
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', 'User created. Share the username and initial password securely.');
    }

    public function editUser(Admin $account)
    {
        return view('admin.users.form', [
            'account' => $account,
            'roleLabels' => self::USER_ROLES,
            'isEditing' => true,
        ]);
    }

    public function updateUser(Request $request, Admin $account)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('admins', 'username')->ignore($account->getKey())],
            'email' => ['required', 'email', 'max:255', Rule::unique('admins', 'email')->ignore($account->getKey())],
            'role' => ['required', Rule::in(array_keys(self::USER_ROLES))],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if ($account->role === 'admin' && $validated['role'] !== 'admin') {
            if ((int) $account->getKey() === (int) session('admin_id')) {
                throw ValidationException::withMessages([
                    'role' => 'You cannot remove your own administrator role.',
                ]);
            }

            if (Admin::query()->where('role', 'admin')->count() <= 1) {
                throw ValidationException::withMessages([
                    'role' => 'The last administrator account cannot be changed to another role.',
                ]);
            }
        }

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $account->update($validated);
        app(AuditLogger::class)->record('user_account_updated', 'admin', $account->id, [
            'role' => $account->role,
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', 'User account updated.');
    }

    public function recentApplicants(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        $applicantsQuery = Applicant::where(function ($query) {
            $query->whereIn('loan_status', ['PENDING_REVIEW', 'SUBMITTED', 'RECOMMENDED'])
                ->orWhere(function ($query) {
                    $query->where('loan_status', 'REJECTED')
                        ->where('credit_recommendation', 'REJECT')
                        ->whereNull('admin_decision_at');
                });
        });
        $this->applyApplicantSearch($applicantsQuery, $search);
        $applicants = $applicantsQuery
            ->orderByDesc('reg_date')
            ->paginate(10)
            ->withQueryString();

        return view('admin.recent-applicants', compact('applicants', 'search'));
    }

    public function approvedLoans(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        $applicantsQuery = Applicant::where('loan_status', 'APPROVED');
        $this->applyApplicantSearch($applicantsQuery, $search);
        $applicants = $applicantsQuery
            ->orderByDesc('reg_date')
            ->paginate(10)
            ->withQueryString();

        return view('admin.approved-loans', compact('applicants', 'search'));
    }

    private function applyApplicantSearch(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $query->where(function (Builder $query) use ($search) {
            $query->where('name', 'like', '%'.$search.'%')
                ->orWhere('nrc', 'like', '%'.$search.'%')
                ->orWhere('contacts', 'like', '%'.$search.'%')
                ->orWhere('cell_number', 'like', '%'.$search.'%');

            if (ctype_digit($search)) {
                $query->orWhere('id', (int) $search);
            }
        });
    }

    public function monthlyReport(Request $request)
    {
        $from = $request->input('from');
        $to = $request->input('to');

        $disbursed = Applicant::query();
        $payments = Payment::query();

        if ($from && $to) {
            $disbursed->whereBetween('reg_date', [$from, $to]);
            $payments->whereBetween('date', [$from, $to]);
        }

        $disbursedLoans = $disbursed->where('loan_status', 'APPROVED')->get();
        $paymentRecords = $payments->get();

        return view('admin.monthly-report', [
            'disbursedLoans' => $disbursedLoans,
            'paymentRecords' => $paymentRecords,
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function auditLogs(Request $request)
    {
        $auditLogs = AuditLog::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(50);

        return view('admin.audit-logs', compact('auditLogs'));
    }

    public function updateCollateralForm(Request $request)
    {
        if (! session('admin_id')) {
            return redirect()->route('admin.login');
        }

        $validated = $request->validate([
            'collateral_form' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ]);

        $upload = $validated['collateral_form'];
        $path = $upload->store('loan-form-documents', 'local');

        if (! $path) {
            return back()->withErrors(['collateral_form' => 'The collateral form could not be saved. Please try again.']);
        }

        $document = LoanFormDocument::query()->first();
        $previousPath = $document?->path;

        if ($document) {
            $document->update([
                'path' => $path,
                'original_name' => $upload->getClientOriginalName(),
            ]);
        } else {
            $document = LoanFormDocument::create([
                'path' => $path,
                'original_name' => $upload->getClientOriginalName(),
            ]);
        }

        if ($previousPath && $previousPath !== $path) {
            $previousDisk = Storage::disk('local')->exists($previousPath) ? 'local' : 'public';
            Storage::disk($previousDisk)->delete($previousPath);
        }

        app(AuditLogger::class)->record('collateral_form_replaced', 'loan_form_document', $document->id);

        return redirect()->route('admin.dashboard')->with('success', 'The downloadable collateral form has been updated.');
    }
}
