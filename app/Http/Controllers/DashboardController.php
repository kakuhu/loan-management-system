<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Applicant;
use App\Models\LoanClosureRequest;
use App\Models\LoanFormDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function userDashboard()
    {
        if (! session('user_id')) {
            return redirect()->route('landing');
        }

        $userName = session('user_name', 'Customer');
        $loanAmount = session('loan_amount', 0);

        return view('dashboard.user', compact('userName', 'loanAmount'));
    }

    public function adminDashboard()
    {
        if (! session('admin_id')) {
            return redirect()->route('admin.login');
        }

        $recentApplicants = Applicant::where(function ($query) {
            $query->whereIn('loan_status', ['PENDING_REVIEW', 'SUBMITTED', 'RECOMMENDED'])
                ->orWhere(function ($query) {
                    $query->where('loan_status', 'REJECTED')
                        ->where('credit_recommendation', 'REJECT')
                        ->whereNull('admin_decision_at');
                });
        })
            ->orderByDesc('reg_date')
            ->limit(5)
            ->get();
        $totalApplicants = Applicant::count();
        $approvedLoans = Applicant::where('loan_status', 'APPROVED')->count();
        $totalDisbursed = Applicant::where('loan_status', 'APPROVED')->sum('loan_amount');
        $loanOfficers = Admin::where('role', 'loan_officer')->count();
        $creditOfficers = Admin::where('role', 'credit_officer')->count();
        $collateralFormDocument = LoanFormDocument::query()->first();
        $pendingClosureRequests = LoanClosureRequest::query()
            ->with(['applicant', 'requestedBy'])
            ->where('status', LoanClosureRequest::STATUS_PENDING)
            ->whereHas('applicant', fn (Builder $query) => $query->where('loan_status', 'APPROVED'))
            ->orderBy('created_at')
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact(
            'recentApplicants',
            'totalApplicants',
            'approvedLoans',
            'totalDisbursed',
            'loanOfficers',
            'creditOfficers',
            'collateralFormDocument',
            'pendingClosureRequests'
        ));
    }

    public function fieldAgentDashboard(Request $request)
    {
        if (! session('staff_id') || ! in_array(session('staff_role'), ['loan_officer', 'field_agent'])) {
            return redirect()->route('loan.officer.login');
        }

        $search = trim($request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ])['search'] ?? '');

        $applicantsQuery = Applicant::where('created_by', session('staff_id'))
            ->whereIn('source', ['field_agent', 'loan_officer'])
            ->whereIn('loan_status', ['PENDING_REVIEW', 'SUBMITTED', 'RECOMMENDED']);
        $reviewedApplicantsQuery = Applicant::where('created_by', session('staff_id'))
            ->whereIn('source', ['field_agent', 'loan_officer'])
            ->whereIn('loan_status', ['APPROVED', 'REJECTED', 'FULLY_REPAID']);
        $this->applyApplicantSearch($applicantsQuery, $search);
        $this->applyApplicantSearch($reviewedApplicantsQuery, $search);

        $applicants = $applicantsQuery
            ->orderByDesc('reg_date')
            ->paginate(10, ['*'], 'active_applicants_page')
            ->withQueryString();
        $reviewedApplicants = $reviewedApplicantsQuery
            ->orderByDesc('reg_date')
            ->paginate(10, ['*'], 'reviewed_applicants_page')
            ->withQueryString();

        return view('field-agent.dashboard', compact('applicants', 'reviewedApplicants', 'search'));
    }

    public function loanOfficerDashboard(Request $request)
    {
        if (! session('staff_id') || ! in_array(session('staff_role'), ['loan_officer', 'field_agent'])) {
            return redirect()->route('loan.officer.login');
        }

        $search = trim($request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ])['search'] ?? '');

        $applicantsQuery = Applicant::where('created_by', session('staff_id'))
            ->whereIn('source', ['loan_officer', 'field_agent'])
            ->whereIn('loan_status', ['PENDING_REVIEW', 'SUBMITTED', 'RECOMMENDED']);
        $reviewedApplicantsQuery = Applicant::where('created_by', session('staff_id'))
            ->whereIn('source', ['loan_officer', 'field_agent'])
            ->whereIn('loan_status', ['APPROVED', 'REJECTED', 'FULLY_REPAID']);
        $this->applyApplicantSearch($applicantsQuery, $search);
        $this->applyApplicantSearch($reviewedApplicantsQuery, $search);

        $applicants = $applicantsQuery
            ->orderByDesc('reg_date')
            ->paginate(10, ['*'], 'active_applicants_page')
            ->withQueryString();
        $reviewedApplicants = $reviewedApplicantsQuery
            ->orderByDesc('reg_date')
            ->paginate(10, ['*'], 'reviewed_applicants_page')
            ->withQueryString();

        return view('staff.loan-officer-dashboard', compact('applicants', 'reviewedApplicants', 'search'));
    }

    public function creditOfficerDashboard(Request $request)
    {
        if (! session('staff_id') || session('staff_role') !== 'credit_officer') {
            return redirect()->route('credit.officer.login');
        }

        $search = trim($request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ])['search'] ?? '');

        $applicantsQuery = Applicant::whereIn('loan_status', ['PENDING_REVIEW', 'SUBMITTED', 'RECOMMENDED']);
        $reviewedApplicantsQuery = Applicant::with('latestClosureRequest')
            ->whereIn('loan_status', ['APPROVED', 'REJECTED', 'FULLY_REPAID']);
        $this->applyApplicantSearch($applicantsQuery, $search);
        $this->applyApplicantSearch($reviewedApplicantsQuery, $search);

        $applicants = $applicantsQuery
            ->orderByDesc('reg_date')
            ->paginate(10, ['*'], 'active_applicants_page')
            ->withQueryString();
        $reviewedApplicants = $reviewedApplicantsQuery
            ->orderByDesc('reg_date')
            ->paginate(10, ['*'], 'reviewed_applicants_page')
            ->withQueryString();

        return view('staff.credit-officer-dashboard', compact('applicants', 'reviewedApplicants', 'search'));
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
}
