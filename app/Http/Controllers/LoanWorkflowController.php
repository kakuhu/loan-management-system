<?php

namespace App\Http\Controllers;

use App\Mail\LoanApprovedMail;
use App\Mail\LoanRejectedMail;
use App\Models\Applicant;
use App\Models\LoanClosureRequest;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class LoanWorkflowController extends Controller
{
    public function submitToCredit(Applicant $applicant): RedirectResponse
    {
        if (! session('staff_id') || ! in_array(session('staff_role'), ['loan_officer', 'field_agent'])) {
            return redirect()->route('loan.officer.login');
        }

        DB::transaction(function () use ($applicant): void {
            $lockedApplicant = Applicant::query()->lockForUpdate()->findOrFail($applicant->id);

            abort_unless((int) $lockedApplicant->created_by === (int) session('staff_id'), 403);
            abort_unless(in_array($lockedApplicant->loan_status, ['PENDING_REVIEW', 'SUBMITTED'], true), 409);

            $lockedApplicant->update([
                'loan_status' => 'PENDING_REVIEW',
                'source' => $lockedApplicant->source ?? 'loan_officer',
            ]);
        });

        app(AuditLogger::class)->record('application_submitted_for_credit_review', 'applicant', $applicant->id);

        return redirect()->route('loan.officer.dashboard')->with('success', 'Application submitted to the credit officer for review.');
    }

    public function recommend(Request $request, Applicant $applicant): RedirectResponse
    {
        if (! session('staff_id') || session('staff_role') !== 'credit_officer') {
            return redirect()->route('credit.officer.login');
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:RECOMMEND,REJECT'],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($applicant, $validated): void {
            $lockedApplicant = Applicant::query()->lockForUpdate()->findOrFail($applicant->id);

            abort_unless(in_array($lockedApplicant->loan_status, ['PENDING_REVIEW', 'RECOMMENDED'], true), 409);

            $lockedApplicant->update([
                'loan_status' => 'RECOMMENDED',
                'credit_recommendation' => $validated['decision'] === 'RECOMMEND' ? 'RECOMMEND' : 'REJECT',
                'review_notes' => $validated['review_notes'] ?? null,
            ]);
        });

        app(AuditLogger::class)->record('credit_recommendation_recorded', 'applicant', $applicant->id, [
            'decision' => $validated['decision'],
        ]);

        return redirect()->route('credit.officer.dashboard')->with('success', 'Recommendation submitted to the admin for final approval.');
    }

    public function finalDecision(Request $request, Applicant $applicant): RedirectResponse
    {
        if (! session('admin_id')) {
            return redirect()->route('admin.login');
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:APPROVED,REJECTED'],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['decision'] === 'REJECTED' && blank($validated['review_notes'] ?? null)) {
            return redirect()->back()->withErrors([
                'review_notes' => 'A rejection reason is required before the loan can be rejected.',
            ])->withInput();
        }

        $applicant = DB::transaction(function () use ($applicant, $validated): Applicant {
            $lockedApplicant = Applicant::query()->lockForUpdate()->findOrFail($applicant->id);
            $isUndecidedCreditRejection = $lockedApplicant->loan_status === 'REJECTED'
                && $lockedApplicant->credit_recommendation === 'REJECT'
                && $lockedApplicant->admin_decision_at === null;

            abort_unless(
                in_array($lockedApplicant->loan_status, ['PENDING_REVIEW', 'SUBMITTED', 'RECOMMENDED'], true)
                    || $isUndecidedCreditRejection,
                409
            );

            $lockedApplicant->update([
                'loan_status' => $validated['decision'],
                'review_notes' => $validated['review_notes'] ?? $lockedApplicant->review_notes,
                'admin_decision_at' => now(),
            ]);

            return $lockedApplicant;
        });

        app(AuditLogger::class)->record('admin_final_decision_recorded', 'applicant', $applicant->id, [
            'decision' => $validated['decision'],
        ]);

        if (filled($applicant->email)) {
            $decisionLabel = strtolower($validated['decision']);
            $mail = $validated['decision'] === 'APPROVED'
                ? new LoanApprovedMail($applicant)
                : new LoanRejectedMail($applicant);

            try {
                Mail::to($applicant->email)->send($mail);
            } catch (Throwable $exception) {
                Log::error('Loan decision was recorded, but its email could not be sent.', [
                    'applicant_id' => $applicant->id,
                    'decision' => $validated['decision'],
                    'exception' => $exception::class,
                ]);

                return redirect()->route('admin.applicants')
                    ->with('warning', "The {$decisionLabel} was recorded, but its email could not be sent. Check the mail configuration.");
            }

            return redirect()->route('admin.applicants')
                ->with('success', "Final decision recorded successfully. The {$decisionLabel} email was sent.");
        }

        return redirect()->route('admin.applicants')
            ->with('warning', 'Final decision recorded successfully, but no email was sent because the applicant has no email address.');
    }

    public function requestClosureApproval(Request $request, Applicant $applicant): RedirectResponse
    {
        if (! session('staff_id') || session('staff_role') !== 'credit_officer') {
            return redirect()->route('credit.officer.login');
        }

        $validated = $request->validate([
            'request_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $closureRequest = DB::transaction(function () use ($applicant, $validated): LoanClosureRequest {
            $lockedApplicant = Applicant::query()->lockForUpdate()->findOrFail($applicant->id);

            if ($lockedApplicant->loan_status !== 'APPROVED') {
                throw ValidationException::withMessages([
                    'closure' => 'Only an approved loan can be submitted for closure approval.',
                ]);
            }

            $hasActiveRequest = LoanClosureRequest::query()
                ->where('applicant_id', $lockedApplicant->id)
                ->whereIn('status', [
                    LoanClosureRequest::STATUS_PENDING,
                    LoanClosureRequest::STATUS_APPROVED,
                ])
                ->exists();

            if ($hasActiveRequest) {
                throw ValidationException::withMessages([
                    'closure' => 'A closure request is already awaiting review or has been approved.',
                ]);
            }

            return LoanClosureRequest::create([
                'applicant_id' => $lockedApplicant->id,
                'requested_by' => session('staff_id'),
                'request_notes' => $validated['request_notes'] ?? null,
                'status' => LoanClosureRequest::STATUS_PENDING,
                'requested_at' => now(),
            ]);
        });

        app(AuditLogger::class)->record('loan_closure_approval_requested', 'loan_closure_request', $closureRequest->id);

        return redirect()->route('credit.officer.dashboard')->with('success', 'Loan closure approval requested from an administrator.');
    }

    public function decideClosureRequest(Request $request, LoanClosureRequest $closureRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:APPROVED,REJECTED'],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['decision'] === 'REJECTED' && blank($validated['review_notes'] ?? null)) {
            return redirect()->back()->withErrors([
                'review_notes' => 'A rejection reason is required before a closure request can be rejected.',
            ])->withInput();
        }

        DB::transaction(function () use ($closureRequest, $validated): void {
            $applicant = Applicant::query()->lockForUpdate()->findOrFail($closureRequest->applicant_id);
            $lockedRequest = LoanClosureRequest::query()->lockForUpdate()->findOrFail($closureRequest->id);

            abort_unless(
                $applicant->loan_status === 'APPROVED'
                    && $lockedRequest->status === LoanClosureRequest::STATUS_PENDING,
                409
            );

            $lockedRequest->update([
                'status' => $validated['decision'],
                'reviewed_by' => session('admin_id'),
                'reviewed_at' => now(),
                'review_notes' => $validated['review_notes'] ?? null,
            ]);
        });

        app(AuditLogger::class)->record('loan_closure_approval_decided', 'loan_closure_request', $closureRequest->id, [
            'decision' => $validated['decision'],
        ]);

        return redirect()->route('admin.dashboard')->with('success', 'Loan closure request decision recorded.');
    }

    public function closeLoan(Request $request, Applicant $applicant): RedirectResponse
    {
        if (! session('staff_id') || session('staff_role') !== 'credit_officer') {
            return redirect()->route('credit.officer.login');
        }

        $validated = $request->validate([
            'completion_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $closureRequest = DB::transaction(function () use ($applicant, $validated): LoanClosureRequest {
            $lockedApplicant = Applicant::query()->lockForUpdate()->findOrFail($applicant->id);

            if ($lockedApplicant->loan_status !== 'APPROVED') {
                throw ValidationException::withMessages([
                    'closure' => 'A closed loan cannot be reopened or closed again.',
                ]);
            }

            $approvedRequest = LoanClosureRequest::query()
                ->where('applicant_id', $lockedApplicant->id)
                ->where('status', LoanClosureRequest::STATUS_APPROVED)
                ->lockForUpdate()
                ->first();

            if (! $approvedRequest) {
                throw ValidationException::withMessages([
                    'closure' => 'An administrator must approve the closure request before the loan can be closed.',
                ]);
            }

            $lockedApplicant->update(['loan_status' => 'FULLY_REPAID']);
            $approvedRequest->update([
                'status' => LoanClosureRequest::STATUS_COMPLETED,
                'completed_by' => session('staff_id'),
                'completed_at' => now(),
                'completion_notes' => $validated['completion_notes'] ?? null,
            ]);

            return $approvedRequest;
        });

        app(AuditLogger::class)->record('loan_marked_fully_repaid', 'loan_closure_request', $closureRequest->id);

        return redirect()->route('credit.officer.dashboard')->with('success', 'Loan marked as fully repaid.');
    }
}
