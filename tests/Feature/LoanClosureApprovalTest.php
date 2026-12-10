<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Applicant;
use App\Models\LoanClosureRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanClosureApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_credit_officer_requests_admin_approval_before_closing_a_loan(): void
    {
        $admin = $this->createAccount('closure-admin', 'admin');
        $creditOfficer = $this->createAccount('closure-credit', 'credit_officer');
        $applicant = $this->createApprovedApplicant();
        $creditSession = [
            'staff_id' => $creditOfficer->id,
            'staff_role' => 'credit_officer',
        ];

        $this->withSession($creditSession)
            ->post(route('credit.officer.close', $applicant))
            ->assertSessionHasErrors('closure');

        $this->assertSame('APPROVED', $applicant->fresh()->loan_status);

        $this->withSession($creditSession)
            ->post(route('credit.officer.closure.request', $applicant), [
                'request_notes' => 'Repayment confirmed.',
            ])
            ->assertRedirect(route('credit.officer.dashboard'));

        $closureRequest = LoanClosureRequest::query()->firstOrFail();
        $this->assertSame(LoanClosureRequest::STATUS_PENDING, $closureRequest->status);

        $this->withSession($creditSession)
            ->post(route('credit.officer.closure.request', $applicant))
            ->assertSessionHasErrors('closure');
        $this->assertDatabaseCount('loan_closure_requests', 1);

        $this->withSession(['admin_id' => $admin->id])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Pending Loan Closure Approvals')
            ->assertSee($applicant->name)
            ->assertSee('Repayment confirmed.');

        $this->withSession(['admin_id' => $admin->id])
            ->post(route('admin.loan_closures.decision', $closureRequest), [
                'decision' => 'APPROVED',
                'review_notes' => 'Approved.',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame('APPROVED', $applicant->fresh()->loan_status);
        $this->assertSame(LoanClosureRequest::STATUS_APPROVED, $closureRequest->fresh()->status);

        $this->withSession($creditSession)
            ->post(route('credit.officer.close', $applicant), [
                'completion_notes' => 'Payment reconciled.',
            ])
            ->assertRedirect(route('credit.officer.dashboard'));

        $this->assertSame('FULLY_REPAID', $applicant->fresh()->loan_status);
        $this->assertDatabaseHas('loan_closure_requests', [
            'id' => $closureRequest->id,
            'status' => LoanClosureRequest::STATUS_COMPLETED,
            'completed_by' => $creditOfficer->id,
            'completion_notes' => 'Payment reconciled.',
        ]);

        $this->withSession($creditSession)
            ->post(route('credit.officer.close', $applicant))
            ->assertSessionHasErrors('closure');
    }

    public function test_rejected_closure_request_must_be_resubmitted_and_closed_loans_cannot_be_reopened(): void
    {
        $admin = $this->createAccount('closure-admin-reject', 'admin');
        $creditOfficer = $this->createAccount('closure-credit-reject', 'credit_officer');
        $loanOfficer = $this->createAccount('closure-loan-officer', 'loan_officer');
        $applicant = $this->createApprovedApplicant([
            'created_by' => $loanOfficer->id,
        ]);
        $creditSession = [
            'staff_id' => $creditOfficer->id,
            'staff_role' => 'credit_officer',
        ];

        $this->withSession($creditSession)
            ->post(route('credit.officer.closure.request', $applicant))
            ->assertRedirect(route('credit.officer.dashboard'));

        $closureRequest = LoanClosureRequest::query()->firstOrFail();
        $this->withSession(['admin_id' => $admin->id])
            ->post(route('admin.loan_closures.decision', $closureRequest), [
                'decision' => 'REJECTED',
            ])
            ->assertSessionHasErrors('review_notes');

        $this->withSession(['admin_id' => $admin->id])
            ->post(route('admin.loan_closures.decision', $closureRequest), [
                'decision' => 'REJECTED',
                'review_notes' => 'Please verify the final payment.',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->withSession($creditSession)
            ->post(route('credit.officer.close', $applicant))
            ->assertSessionHasErrors('closure');

        $this->withSession($creditSession)
            ->post(route('credit.officer.closure.request', $applicant))
            ->assertRedirect(route('credit.officer.dashboard'));

        $this->assertDatabaseCount('loan_closure_requests', 2);

        $applicant->update(['loan_status' => 'FULLY_REPAID']);

        $this->withSession($creditSession)
            ->post(route('credit.officer.recommend', $applicant), [
                'decision' => 'RECOMMEND',
            ])
            ->assertStatus(409);

        $this->withSession(['admin_id' => $admin->id])
            ->post(route('admin.application.decision', $applicant), [
                'decision' => 'APPROVED',
            ])
            ->assertStatus(409);

        $this->withSession([
            'staff_id' => $loanOfficer->id,
            'staff_role' => 'loan_officer',
        ])->post(route('loan.officer.submit', $applicant))
            ->assertStatus(409);

        $this->assertSame('FULLY_REPAID', $applicant->fresh()->loan_status);
    }

    private function createApprovedApplicant(array $attributes = []): Applicant
    {
        return Applicant::create(array_merge([
            'name' => 'Closure Test Client',
            'email' => 'closure@example.com',
            'nrc' => '123456/78/9',
            'contacts' => '0977000000',
            'loan_amount' => 5000,
            'loan_duration' => 12,
            'loan_status' => 'APPROVED',
            'source' => 'loan_officer',
            'reg_date' => now()->toDateString(),
        ], $attributes));
    }

    private function createAccount(string $username, string $role): Admin
    {
        return Admin::create([
            'username' => $username,
            'password' => 'hashed-password',
            'role' => $role,
        ]);
    }
}
