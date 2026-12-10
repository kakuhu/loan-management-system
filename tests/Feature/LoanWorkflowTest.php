<?php

namespace Tests\Feature;

use App\Mail\LoanApprovedMail;
use App\Mail\LoanRejectedMail;
use App\Models\Admin;
use App\Models\Applicant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LoanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_login_is_removed_and_dashboard_redirects_to_landing(): void
    {
        $this->get('/login')->assertNotFound();
        $this->post('/login')->assertNotFound();
        $this->get('/dashboard')->assertRedirect(route('landing'));
    }

    public function test_admin_login_rejects_staff_accounts(): void
    {
        Admin::create([
            'username' => 'staff-only',
            'password' => Hash::make('password123'),
            'role' => 'loan_officer',
        ]);

        $response = $this->post(route('admin.login.submit'), [
            'username' => 'staff-only',
            'password' => 'password123',
        ]);

        $response->assertRedirect()->assertSessionMissing('admin_id');
    }

    public function test_admin_access_is_revoked_when_account_role_changes(): void
    {
        $admin = Admin::create([
            'username' => 'demoted-admin',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);
        $admin->update(['role' => 'loan_officer']);

        $this->withSession(['admin_id' => $admin->id])
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_staff_access_is_revoked_when_account_role_changes(): void
    {
        $staff = Admin::create([
            'username' => 'demoted-officer',
            'password' => Hash::make('password123'),
            'role' => 'loan_officer',
        ]);
        $staff->update(['role' => 'credit_officer']);

        $this->withSession([
            'staff_id' => $staff->id,
            'staff_role' => 'loan_officer',
        ])->get(route('loan.officer.dashboard'))
            ->assertRedirect(route('loan.officer.login'))
            ->assertSessionMissing('staff_id');
    }

    public function test_login_rate_limit_blocks_repeated_failed_attempts(): void
    {
        $username = 'rate-limit-test';
        $ip = '192.0.2.88';
        $identifierKey = 'auth-login:identifier:' . hash('sha256', $username . '|' . $ip);
        $ipKey = 'auth-login:ip:' . hash('sha256', $ip);
        RateLimiter::clear($identifierKey);
        RateLimiter::clear($ipKey);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post(route('admin.login.submit'), [
                    'username' => $username,
                    'password' => 'incorrect-password',
                ])->assertRedirect();
        }

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('admin.login.submit'), [
                'username' => $username,
                'password' => 'incorrect-password',
            ])->assertTooManyRequests()
            ->assertHeader('Retry-After');

        RateLimiter::clear($identifierKey);
        RateLimiter::clear($ipKey);
    }

    public function test_logout_invalidates_staff_and_admin_session_data(): void
    {
        $this->withSession([
            'admin_id' => 1,
            'staff_id' => 1,
            'staff_role' => 'admin',
        ])->post(route('logout'))
            ->assertRedirect(route('landing'))
            ->assertSessionMissing('admin_id')
            ->assertSessionMissing('staff_id');
    }

    public function test_loan_officer_can_submit_stock_of_item_sold_as_text(): void
    {
        $loanOfficer = Admin::create([
            'username' => 'loan-officer-submitter',
            'password' => Hash::make('password123'),
            'role' => 'loan_officer',
        ]);
        $admin = Admin::create([
            'username' => 'stale-admin-session',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $response = $this->withSession([
            'admin_id' => $admin->id,
            'staff_id' => $loanOfficer->id,
            'staff_role' => 'loan_officer',
        ])->post(route('loan.officer.applications.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'nrc' => '123456/78/9',
            'contacts' => '0977000000',
            'stock_of_item_sold' => '10 bags of maize',
            'loanamount' => '5000',
            'loanduration' => '12',
        ]);

        $response->assertRedirect(route('loan.officer.dashboard'));
        $applicant = Applicant::query()->where('email', 'jane@example.com')->firstOrFail();
        $this->assertSame('10 bags of maize', $applicant->stock_of_item_sold);
        $this->assertSame(32.0, (float) $applicant->interest_rate);
        $this->assertSame(1600.0, (float) $applicant->interest_amount);
        $this->assertSame(100.0, (float) $applicant->loan_processing_fee);
        $this->assertSame(6600.0, (float) $applicant->total_amount_repayable);
        $this->assertSame(5, $applicant->loan_duration);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $loanOfficer->id,
            'actor_role' => 'loan_officer',
            'action' => 'application_created',
            'subject_type' => 'applicant',
            'subject_id' => $applicant->id,
        ]);
    }

    public function test_marketer_loan_terms_are_calculated_server_side_and_amount_must_match_guide(): void
    {
        $loanOfficer = Admin::create([
            'username' => 'guide-terms-officer',
            'password' => Hash::make('password123'),
            'role' => 'loan_officer',
        ]);

        $session = [
            'staff_id' => $loanOfficer->id,
            'staff_role' => 'loan_officer',
        ];

        $this->withSession($session)->post(route('loan.officer.applications.store'), [
            'name' => 'Guide Client',
            'email' => 'guide-client@example.com',
            'nrc' => '123456/78/9',
            'contacts' => '0977000000',
            'loanamount' => '5000',
            'interest_rate' => '1',
            'interest_amount' => '1',
            'loan_processing_fee' => '1',
            'total_amount_repayable' => '1',
            'loanduration' => '1',
        ])->assertRedirect(route('loan.officer.dashboard'));

        $applicant = Applicant::query()->where('email', 'guide-client@example.com')->firstOrFail();
        $this->assertSame(32.0, (float) $applicant->interest_rate);
        $this->assertSame(1600.0, (float) $applicant->interest_amount);
        $this->assertSame(100.0, (float) $applicant->loan_processing_fee);
        $this->assertSame(6600.0, (float) $applicant->total_amount_repayable);
        $this->assertSame(5, $applicant->loan_duration);

        $this->withSession($session)->from(route('loan.officer.applications.create'))
            ->post(route('loan.officer.applications.store'), [
                'name' => 'Invalid Guide Client',
                'email' => 'invalid-guide-client@example.com',
                'nrc' => '123456/78/9',
                'contacts' => '0977000000',
                'loanamount' => '5200',
            ])
            ->assertSessionHasErrors('loanamount');

        $this->assertDatabaseMissing('applicants', [
            'email' => 'invalid-guide-client@example.com',
        ]);
    }

    public function test_admin_can_view_audit_trail_but_other_roles_cannot(): void
    {
        $admin = Admin::create([
            'username' => 'audit-admin',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);
        $creditOfficer = Admin::create([
            'username' => 'audit-credit',
            'password' => Hash::make('password123'),
            'role' => 'credit_officer',
        ]);

        $this->withSession(['admin_id' => $admin->id])
            ->get(route('admin.audit_logs'))
            ->assertOk()
            ->assertSee('Audit Trail');

        $this->withSession([
            'admin_id' => null,
            'staff_id' => $creditOfficer->id,
            'staff_role' => 'credit_officer',
        ])->get(route('admin.audit_logs'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_loan_officer_cannot_submit_another_officers_application(): void
    {
        $loanOfficer = Admin::create([
            'username' => 'owner-officer',
            'password' => Hash::make('password123'),
            'role' => 'loan_officer',
        ]);
        $otherOfficer = Admin::create([
            'username' => 'other-officer',
            'password' => Hash::make('password123'),
            'role' => 'loan_officer',
        ]);
        $applicant = Applicant::create([
            'name' => 'Other Officer Client',
            'email' => 'other-client@example.com',
            'nrc' => '987654/32/1',
            'contacts' => '0977000000',
            'loan_amount' => 5000,
            'loan_duration' => 12,
            'loan_status' => 'SUBMITTED',
            'source' => 'loan_officer',
            'created_by' => $otherOfficer->id,
            'reg_date' => now()->toDateString(),
        ]);

        $this->withSession([
            'staff_id' => $loanOfficer->id,
            'staff_role' => 'loan_officer',
        ])->post(route('loan.officer.submit', $applicant))
            ->assertForbidden();

        $this->assertDatabaseHas('applicants', [
            'id' => $applicant->id,
            'loan_status' => 'SUBMITTED',
        ]);
    }

    public function test_admin_dashboard_lists_uploaded_documents(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('applicants/pay-slip.pdf', 'pay slip');
        Admin::create([
            'username' => 'documents-admin',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $applicant = Applicant::create([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'nrc' => '123456/78/9',
            'contacts' => '0977000000',
            'loan_amount' => 5000,
            'loan_duration' => 12,
            'loan_status' => 'PENDING_REVIEW',
            'attachment' => 'applicants/pay-slip.pdf',
            'credit_recommendation' => 'RECOMMEND',
            'review_notes' => 'Client has a stable income and collateral.',
            'source' => 'web',
            'reg_date' => now()->toDateString(),
        ]);

        $response = $this->withSession(['admin_id' => 1])->get('/admin/recent-applicants');

        $response->assertStatus(200)
            ->assertSee('Collateral document')
            ->assertSee(route('applicant.document.download', [$applicant, 'attachment']))
            ->assertSee('Recommendation')
            ->assertSee('Client has a stable income and collateral.');
    }

    public function test_applicant_document_route_does_not_serve_legacy_public_files(): void
    {
        Admin::create([
            'username' => 'legacy-admin',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $legacyFileName = 'legacy-pay-slip-' . uniqid() . '.pdf';
        $legacyFileDir = public_path('file');
        if (! is_dir($legacyFileDir)) {
            mkdir($legacyFileDir, 0777, true);
        }
        $legacyFilePath = $legacyFileDir . DIRECTORY_SEPARATOR . $legacyFileName;
        file_put_contents($legacyFilePath, 'legacy pdf content');

        try {
            $applicant = Applicant::create([
                'name' => 'Legacy File Client',
                'email' => 'legacy@example.com',
                'nrc' => '987',
                'contacts' => '0999999999',
                'loan_amount' => 4500,
                'loan_duration' => 10,
                'loan_status' => 'PENDING_REVIEW',
                'attachment' => 'file/' . $legacyFileName,
                'source' => 'web',
                'reg_date' => now()->toDateString(),
            ]);

            $response = $this->withSession(['admin_id' => 1])->get('/admin/recent-applicants');

            $response->assertStatus(200)
                ->assertSee('Collateral document')
                ->assertSee(route('applicant.document.download', [$applicant, 'attachment']));

            $this->withSession(['admin_id' => 1])
                ->get(route('applicant.document.download', [$applicant, 'attachment']))
                ->assertNotFound();
        } finally {
            if (file_exists($legacyFilePath)) {
                unlink($legacyFilePath);
            }
        }
    }

    public function test_staff_application_saves_documents_to_private_storage(): void
    {
        Storage::fake('local');
        config(['documents.encryption_key' => 'base64:'.base64_encode(str_repeat('x', 32))]);
        $staff = Admin::create([
            'username' => 'uploading-officer',
            'password' => Hash::make('password123'),
            'role' => 'loan_officer',
        ]);
        $attachmentUpload = UploadedFile::fake()->create('collateral.pdf', 100, 'application/pdf');
        $attachmentContents = $attachmentUpload->get();

        $this->withSession([
            'staff_id' => $staff->id,
            'staff_role' => 'loan_officer',
        ])->post(route('loan.officer.applications.store'), [
            'name' => 'Private Upload Client',
            'email' => 'private-upload@example.com',
            'nrc' => '123456/78/9',
            'contacts' => '0977000000',
            'loanamount' => '5000',
            'loanduration' => '12',
            'attachment' => $attachmentUpload,
            'signed_form' => UploadedFile::fake()->create('signed-form.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('loan.officer.dashboard'));

        $applicant = Applicant::query()->where('email', 'private-upload@example.com')->firstOrFail();

        foreach (['attachment', 'signed_form'] as $field) {
            $this->assertStringStartsWith('applicant-documents-encrypted/', $applicant->{$field});
            Storage::disk('local')->assertExists($applicant->{$field});
            $this->assertFileDoesNotExist(public_path($applicant->{$field}));
        }
        $this->assertNotSame($attachmentContents, Storage::disk('local')->get($applicant->attachment));

        $this->withSession([
            'staff_id' => $staff->id,
            'staff_role' => 'loan_officer',
        ])->get(route('applicant.document.download', [$applicant, 'attachment']))
            ->assertOk()
            ->assertDownload('attachment.pdf')
            ->assertStreamedContent($attachmentContents);
    }

    public function test_admin_dashboard_recent_applications_only_shows_active_submissions(): void
    {
        Admin::create([
            'username' => 'adminuser',
            'password' => Hash::make('adminpass'),
            'role' => 'admin',
        ]);

        Applicant::create([
            'name' => 'Active Pending Client',
            'email' => 'pending@example.com',
            'nrc' => '111',
            'contacts' => '111',
            'loan_amount' => 2000,
            'loan_duration' => 6,
            'loan_status' => 'PENDING_REVIEW',
            'source' => 'loan_officer',
            'reg_date' => now()->toDateString(),
        ]);

        Applicant::create([
            'name' => 'Active Recommended Client',
            'email' => 'recommended@example.com',
            'nrc' => '222',
            'contacts' => '222',
            'loan_amount' => 3000,
            'loan_duration' => 8,
            'loan_status' => 'RECOMMENDED',
            'source' => 'credit_officer',
            'reg_date' => now()->toDateString(),
        ]);

        Applicant::create([
            'name' => 'Old Approved Client',
            'email' => 'approved@example.com',
            'nrc' => '333',
            'contacts' => '333',
            'loan_amount' => 4000,
            'loan_duration' => 10,
            'loan_status' => 'APPROVED',
            'source' => 'loan_officer',
            'reg_date' => now()->toDateString(),
        ]);

        Applicant::create([
            'name' => 'Old Rejected Client',
            'email' => 'rejected@example.com',
            'nrc' => '444',
            'contacts' => '444',
            'loan_amount' => 5000,
            'loan_duration' => 12,
            'loan_status' => 'REJECTED',
            'source' => 'loan_officer',
            'reg_date' => now()->toDateString(),
        ]);

        $response = $this->withSession([
            'admin_id' => 1,
            'admin_name' => 'adminuser',
        ])->get('/admin/dashboard');

        $response->assertStatus(200)
            ->assertSee('Active Pending Client')
            ->assertSee('Active Recommended Client')
            ->assertDontSee('Old Approved Client')
            ->assertDontSee('Old Rejected Client');
    }

    public function test_loan_officer_dashboard_keeps_decisioned_applications_visible(): void
    {
        $loanOfficer = Admin::create([
            'username' => 'loanofficer',
            'password' => Hash::make('password123'),
            'role' => 'loan_officer',
        ]);

        Applicant::create([
            'name' => 'Approved Client',
            'email' => 'approved@example.com',
            'nrc' => '333',
            'contacts' => '999',
            'loan_amount' => 4000,
            'loan_duration' => 10,
            'loan_status' => 'APPROVED',
            'source' => 'loan_officer',
            'created_by' => $loanOfficer->id,
            'reg_date' => now()->toDateString(),
        ]);

        Applicant::create([
            'name' => 'Rejected Client',
            'email' => 'rejected@example.com',
            'nrc' => '444',
            'contacts' => '777',
            'loan_amount' => 3500,
            'loan_duration' => 9,
            'loan_status' => 'REJECTED',
            'source' => 'loan_officer',
            'created_by' => $loanOfficer->id,
            'reg_date' => now()->toDateString(),
        ]);

        $response = $this->withSession([
            'staff_id' => $loanOfficer->id,
            'staff_name' => 'loanofficer',
            'staff_role' => 'loan_officer',
        ])->get('/loan-officer/dashboard');

        $response->assertStatus(200)
            ->assertSee('Approved Client')
            ->assertSee('APPROVED')
            ->assertSee('Rejected Client')
            ->assertSee('REJECTED');
    }

    public function test_loan_officer_dashboard_has_dedicated_reviewed_applications_section(): void
    {
        $loanOfficer = Admin::create([
            'username' => 'loanofficer',
            'password' => Hash::make('password123'),
            'role' => 'loan_officer',
        ]);

        Applicant::create([
            'name' => 'Reviewed Client',
            'email' => 'reviewed@example.com',
            'nrc' => '555',
            'contacts' => '111',
            'loan_amount' => 8000,
            'loan_duration' => 18,
            'loan_status' => 'APPROVED',
            'source' => 'loan_officer',
            'created_by' => $loanOfficer->id,
            'credit_recommendation' => 'RECOMMEND',
            'review_notes' => 'Approved after review.',
            'reg_date' => now()->toDateString(),
        ]);

        $response = $this->withSession([
            'staff_id' => $loanOfficer->id,
            'staff_name' => 'loanofficer',
            'staff_role' => 'loan_officer',
        ])->get('/loan-officer/dashboard');

        $response->assertStatus(200)
            ->assertSee('Reviewed Applications')
            ->assertSee('Reviewed Client')
            ->assertSee('APPROVED');
    }

    public function test_field_agent_dashboard_has_reviewed_applications_section(): void
    {
        $agent = Admin::create([
            'username' => 'fieldagent1',
            'password' => Hash::make('password123'),
            'role' => 'field_agent',
        ]);

        Applicant::create([
            'name' => 'Reviewed Field Client',
            'email' => 'fieldreviewed@example.com',
            'nrc' => '666',
            'contacts' => '222',
            'loan_amount' => 9000,
            'loan_duration' => 20,
            'loan_status' => 'APPROVED',
            'source' => 'field_agent',
            'created_by' => $agent->id,
            'review_notes' => 'Approved by credit.',
            'reg_date' => now()->toDateString(),
        ]);

        $response = $this->withSession([
            'staff_id' => $agent->id,
            'staff_name' => 'fieldagent1',
            'staff_role' => 'field_agent',
        ])->get('/field-agent/dashboard');

        $response->assertStatus(200)
            ->assertSee('Reviewed Applications')
            ->assertSee('Reviewed Field Client')
            ->assertSee('APPROVED');
    }

    public function test_credit_officer_dashboard_has_reviewed_applications_section(): void
    {
        $creditOfficer = Admin::create([
            'username' => 'creditofficer',
            'password' => Hash::make('password123'),
            'role' => 'credit_officer',
        ]);

        Applicant::create([
            'name' => 'Reviewed Credit Client',
            'email' => 'creditreviewed@example.com',
            'nrc' => '777',
            'contacts' => '333',
            'loan_amount' => 10000,
            'loan_duration' => 24,
            'loan_status' => 'REJECTED',
            'source' => 'loan_officer',
            'created_by' => 1,
            'credit_recommendation' => 'REJECT',
            'review_notes' => 'Rejected due to risk.',
            'reg_date' => now()->toDateString(),
        ]);

        $response = $this->withSession([
            'staff_id' => $creditOfficer->id,
            'staff_name' => 'creditofficer',
            'staff_role' => 'credit_officer',
        ])->get('/credit-officer/dashboard');

        $response->assertStatus(200)
            ->assertSee('Reviewed Applications')
            ->assertSee('Reviewed Credit Client')
            ->assertSee('REJECTED');
    }

    public function test_staff_application_form_collects_business_and_personal_details_from_reference(): void
    {
        $loanOfficer = Admin::create([
            'username' => 'loanofficer',
            'password' => Hash::make('password123'),
            'role' => 'loan_officer',
        ]);

        $response = $this->withSession([
            'staff_id' => $loanOfficer->id,
            'staff_name' => 'loanofficer',
            'staff_role' => 'loan_officer',
        ])->get('/loan-officer/applications/create');

        $response->assertStatus(200)
            ->assertSee('Date of birth')
            ->assertSee('GPS coordinates & location')
            ->assertSee('Business information')
            ->assertSee('Amount Applied For ZMW')
            ->assertSee('Loan Tenure (Duration)')
            ->assertSee('value="5 weeks"', false)
            ->assertSee('id="interest_amount"', false)
            ->assertSee('readonly', false);
    }

    public function test_admin_approval_sends_email_to_client(): void
    {
        Mail::fake();

        $admin = Admin::create([
            'username' => 'adminuser',
            'password' => Hash::make('adminpass'),
            'role' => 'admin',
        ]);

        $applicant = Applicant::create([
            'name' => 'Approved Client',
            'email' => 'client@example.com',
            'nrc' => '123',
            'contacts' => '0977000000',
            'loan_amount' => 5000,
            'loan_processing_fee' => 100,
            'loan_duration' => 5,
            'loan_status' => 'RECOMMENDED',
            'source' => 'loan_officer',
            'reg_date' => now()->toDateString(),
        ]);

        $response = $this->withSession([
            'admin_id' => $admin->id,
            'admin_name' => 'adminuser',
        ])->post('/admin/applications/' . $applicant->id . '/decision', [
            'decision' => 'APPROVED',
            'review_notes' => 'Approved after review.',
        ]);

        $response->assertRedirect('/admin/recent-applicants');

        Mail::assertSent(LoanApprovedMail::class, function ($mail) use ($applicant) {
            return $mail->hasTo($applicant->email)
                && $mail->applicant->id === $applicant->id
                && str_contains($mail->render(), 'loan application has been approved')
                && str_contains($mail->render(), 'ZMW 4,900.00')
                && str_contains($mail->render(), '5 weeks');
        });
        Mail::assertNothingQueued();
    }

    public function test_salary_backed_approval_email_reports_net_disbursement_and_four_weeks(): void
    {
        Mail::fake();

        $admin = Admin::create([
            'username' => 'salary-backed-email-admin',
            'password' => Hash::make('adminpass'),
            'role' => 'admin',
        ]);

        $applicant = Applicant::create([
            'name' => 'Salary Backed Client',
            'email' => 'salary-backed@example.com',
            'nrc' => 'salary-backed-nrc',
            'contacts' => '0977000000',
            'loan_amount' => 5000,
            'loan_processing_fee' => 100,
            'loan_duration' => 1,
            'loan_status' => 'RECOMMENDED',
            'source' => 'web',
            'reg_date' => now()->toDateString(),
        ]);

        $this->withSession([
            'admin_id' => $admin->id,
            'admin_name' => 'salary-backed-email-admin',
        ])->post('/admin/applications/'.$applicant->id.'/decision', [
            'decision' => 'APPROVED',
        ])->assertRedirect('/admin/recent-applicants');

        Mail::assertSent(LoanApprovedMail::class, function ($mail) use ($applicant) {
            return $mail->hasTo($applicant->email)
                && str_contains($mail->render(), 'ZMW 4,900.00')
                && str_contains($mail->render(), '4 weeks');
        });
        Mail::assertNothingQueued();
    }

    public function test_email_send_failure_does_not_reverse_admin_loan_approval(): void
    {
        $admin = Admin::create([
            'username' => 'queue-failure-admin',
            'password' => Hash::make('adminpass'),
            'role' => 'admin',
        ]);

        $applicant = Applicant::create([
            'name' => 'Approval Without Mail',
            'email' => 'client@example.com',
            'nrc' => 'queue-failure-nrc',
            'contacts' => '0977000000',
            'loan_amount' => 5000,
            'loan_duration' => 12,
            'loan_status' => 'RECOMMENDED',
            'source' => 'loan_officer',
            'reg_date' => now()->toDateString(),
        ]);

        $pendingMail = new class
        {
            public function send($mail): void
            {
                throw new \RuntimeException('SMTP unavailable');
            }
        };

        Mail::shouldReceive('to')
            ->once()
            ->with($applicant->email)
            ->andReturn($pendingMail);

        $this->withSession([
            'admin_id' => $admin->id,
            'admin_name' => 'queue-failure-admin',
        ])->post('/admin/applications/'.$applicant->id.'/decision', [
            'decision' => 'APPROVED',
            'review_notes' => 'Approved after review.',
        ])->assertRedirect('/admin/recent-applicants')
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('applicants', [
            'id' => $applicant->id,
            'loan_status' => 'APPROVED',
        ]);
    }

    public function test_admin_can_reject_application_with_comments_for_staff(): void
    {
        Mail::fake();

        $admin = Admin::create([
            'username' => 'adminuser',
            'password' => Hash::make('adminpass'),
            'role' => 'admin',
        ]);

        $applicant = Applicant::create([
            'name' => 'Rejected Client',
            'email' => 'reject@example.com',
            'nrc' => '222',
            'contacts' => '0766000000',
            'loan_amount' => 3500,
            'loan_duration' => 8,
            'loan_status' => 'RECOMMENDED',
            'source' => 'loan_officer',
            'reg_date' => now()->toDateString(),
        ]);

        $response = $this->withSession([
            'admin_id' => $admin->id,
            'admin_name' => 'adminuser',
        ])->post('/admin/applications/' . $applicant->id . '/decision', [
            'decision' => 'REJECTED',
            'review_notes' => 'Income documents were incomplete.',
        ]);

        $response->assertRedirect('/admin/recent-applicants');
        $this->assertDatabaseHas('applicants', [
            'id' => $applicant->id,
            'loan_status' => 'REJECTED',
            'review_notes' => 'Income documents were incomplete.',
        ]);

        Mail::assertSent(LoanRejectedMail::class, function ($mail) use ($applicant) {
            return $mail->hasTo($applicant->email)
                && $mail->applicant->id === $applicant->id
                && str_contains($mail->render(), 'Income documents were incomplete.');
        });
        Mail::assertNothingQueued();
    }

    public function test_email_send_failure_does_not_reverse_admin_loan_rejection(): void
    {
        $admin = Admin::create([
            'username' => 'rejection-queue-failure-admin',
            'password' => Hash::make('adminpass'),
            'role' => 'admin',
        ]);

        $applicant = Applicant::create([
            'name' => 'Rejection Without Mail',
            'email' => 'rejection-queue-failure@example.com',
            'nrc' => 'rejection-queue-failure-nrc',
            'contacts' => '0977000000',
            'loan_amount' => 5000,
            'loan_duration' => 12,
            'loan_status' => 'RECOMMENDED',
            'source' => 'loan_officer',
            'reg_date' => now()->toDateString(),
        ]);

        $pendingMail = new class
        {
            public function send($mail): void
            {
                throw new \RuntimeException('SMTP unavailable');
            }
        };

        Mail::shouldReceive('to')
            ->once()
            ->with($applicant->email)
            ->andReturn($pendingMail);

        $this->withSession([
            'admin_id' => $admin->id,
            'admin_name' => 'rejection-queue-failure-admin',
        ])->post('/admin/applications/'.$applicant->id.'/decision', [
            'decision' => 'REJECTED',
            'review_notes' => 'The required documents were incomplete.',
        ])->assertRedirect('/admin/recent-applicants')
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('applicants', [
            'id' => $applicant->id,
            'loan_status' => 'REJECTED',
            'review_notes' => 'The required documents were incomplete.',
        ]);
    }

    public function test_credit_officer_cannot_close_a_loan_without_admin_approval(): void
    {
        $creditOfficer = Admin::create([
            'username' => 'creditofficer',
            'password' => Hash::make('password123'),
            'role' => 'credit_officer',
        ]);

        $applicant = Applicant::create([
            'name' => 'Repaid Client',
            'email' => 'repaid@example.com',
            'nrc' => '998',
            'contacts' => '0777000000',
            'loan_amount' => 6500,
            'loan_duration' => 12,
            'loan_status' => 'APPROVED',
            'source' => 'loan_officer',
            'reg_date' => now()->toDateString(),
        ]);

        $this->withSession([
            'staff_id' => $creditOfficer->id,
            'staff_name' => 'creditofficer',
            'staff_role' => 'credit_officer',
        ])->post(route('credit.officer.close', $applicant), [
            'completion_notes' => 'Customer has fully repaid the loan balance.',
        ])->assertSessionHasErrors('closure');

        $this->assertDatabaseHas('applicants', [
            'id' => $applicant->id,
            'loan_status' => 'APPROVED',
        ]);
        $this->assertDatabaseCount('loan_closure_requests', 0);
    }

    public function test_loan_officer_can_login_and_access_dashboard(): void
    {
        $admin = Admin::create([
            'username' => 'existing-admin-session',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);
        Admin::create([
            'username' => 'loanofficer',
            'password' => Hash::make('password123'),
            'role' => 'loan_officer',
        ]);

        $response = $this->withSession(['admin_id' => $admin->id])->post('/loan-officer/login', [
            'username' => 'loanofficer',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/loan-officer/dashboard')
            ->assertSessionMissing('admin_id')
            ->assertSessionHas('staff_role', 'loan_officer');
    }

    public function test_field_agents_cannot_self_register_and_admin_dashboard_shows_role_summary(): void
    {
        Admin::create([
            'username' => 'adminuser',
            'password' => Hash::make('adminpass'),
            'role' => 'admin',
        ]);

        Admin::create([
            'username' => 'loanofficer',
            'password' => Hash::make('password123'),
            'role' => 'loan_officer',
        ]);

        Admin::create([
            'username' => 'creditofficer',
            'password' => Hash::make('password123'),
            'role' => 'credit_officer',
        ]);

        $this->post('/field-agent/register', [
            'username' => 'fieldagent1',
        ])->assertStatus(405);

        $this->get('/field-agent/register')->assertNotFound();

        Admin::create([
            'name' => 'Field Agent One',
            'username' => 'fieldagent1',
            'email' => 'fieldagent1@example.com',
            'password' => 'secret123',
            'role' => 'field_agent',
        ]);
        $this->assertDatabaseHas('admins', [
            'username' => 'fieldagent1',
            'role' => 'field_agent',
        ]);

        $this->get('/field-agent/login')->assertRedirect(route('loan.officer.login'));
        $this->post('/field-agent/login')->assertRedirect(route('loan.officer.login'));
        $this->get('/field-agent/dashboard')->assertRedirect(route('loan.officer.login'));

        $this->post(route('loan.officer.login.submit'), [
            'username' => 'fieldagent1',
            'password' => 'secret123',
        ])->assertRedirect(route('field.agent.dashboard'));

        $dashboardResponse = $this->withSession(['admin_id' => 1, 'admin_name' => 'adminuser'])->get('/admin/dashboard');

        $dashboardResponse->assertStatus(200)
            ->assertSee('Loan Officers')
            ->assertSee('Credit Officers');
    }

    public function test_loan_officer_can_create_client_application_for_credit_review(): void
    {
        Admin::create([
            'username' => 'loanofficer',
            'password' => Hash::make('password123'),
            'role' => 'loan_officer',
        ]);

        $response = $this->withSession([
            'staff_id' => 1,
            'staff_name' => 'loanofficer',
            'staff_role' => 'loan_officer',
        ])->post('/loan-officer/applications', [
            'name' => 'Client One',
            'email' => 'client@example.com',
            'nrc' => '123456/78/9',
            'contacts' => '0977000000',
            'loanamount' => 5000,
            'loanduration' => 12,
            'source' => 'loan_officer',
        ]);

        $response->assertRedirect('/loan-officer/dashboard');
        $this->assertDatabaseHas('applicants', [
            'email' => 'client@example.com',
            'source' => 'loan_officer',
            'loan_status' => 'PENDING_REVIEW',
            'created_by' => 1,
        ]);
    }

    public function test_loan_officer_dashboard_only_shows_their_own_applications_and_web_apps_ignore_them(): void
    {
        $loanOfficer = Admin::create([
            'username' => 'loanofficer',
            'password' => Hash::make('password123'),
            'role' => 'loan_officer',
        ]);

        Applicant::create([
            'name' => 'My Client',
            'email' => 'mine@example.com',
            'nrc' => '111',
            'contacts' => '123',
            'loan_amount' => 2000,
            'loan_duration' => 6,
            'loan_status' => 'PENDING_REVIEW',
            'source' => 'loan_officer',
            'created_by' => $loanOfficer->id,
            'reg_date' => now()->toDateString(),
        ]);

        Applicant::create([
            'name' => 'Web Client',
            'email' => 'web@example.com',
            'nrc' => '222',
            'contacts' => '456',
            'loan_amount' => 3000,
            'loan_duration' => 8,
            'loan_status' => 'PENDING_REVIEW',
            'source' => 'web',
            'created_by' => null,
            'reg_date' => now()->toDateString(),
        ]);

        $response = $this->withSession([
            'staff_id' => $loanOfficer->id,
            'staff_name' => 'loanofficer',
            'staff_role' => 'loan_officer',
        ])->get('/loan-officer/dashboard');

        $response->assertStatus(200)
            ->assertSee('mine@example.com')
            ->assertDontSee('web@example.com');
    }
}
