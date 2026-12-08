<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Applicant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicantSearchAndDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_search_recent_and_approved_applicants_by_name_nrc_or_contact(): void
    {
        $admin = Admin::create([
            'username' => 'applicant-search-admin',
            'password' => 'password123',
            'role' => 'admin',
        ]);
        $recent = $this->createApplicant([
            'name' => 'Jane Searchable',
            'email' => 'jane-searchable@example.com',
            'nrc' => '123456/78/9',
            'contacts' => '+260977123456',
            'loan_status' => 'PENDING_REVIEW',
        ]);
        $approved = $this->createApplicant([
            'name' => 'John Approved',
            'email' => 'john-approved@example.com',
            'nrc' => '987654/32/1',
            'contacts' => '+260966222333',
            'loan_status' => 'APPROVED',
        ]);

        foreach (['Jane Searchable', '123456/78/9', '+260977123456'] as $search) {
            $this->withSession(['admin_id' => $admin->id])
                ->get(route('admin.applicants', ['search' => $search]))
                ->assertOk()
                ->assertSee('jane-searchable@example.com')
                ->assertDontSee('john-approved@example.com');
        }

        foreach (['John Approved', '987654/32/1', '+260966222333'] as $search) {
            $this->withSession(['admin_id' => $admin->id])
                ->get(route('admin.approved_loans', ['search' => $search]))
                ->assertOk()
                ->assertSee('john-approved@example.com')
                ->assertDontSee('jane-searchable@example.com');
        }

        $this->assertNotSame($recent->id, $approved->id);
    }

    public function test_loan_officer_search_is_limited_to_their_own_applications(): void
    {
        $officer = Admin::create([
            'username' => 'search-officer',
            'password' => 'password123',
            'role' => 'loan_officer',
        ]);
        $otherOfficer = Admin::create([
            'username' => 'other-search-officer',
            'password' => 'password123',
            'role' => 'loan_officer',
        ]);
        $this->createApplicant([
            'name' => 'Owned Client',
            'email' => 'owned-client@example.com',
            'nrc' => '111111/11/1',
            'contacts' => '0977000111',
            'created_by' => $officer->id,
            'source' => 'loan_officer',
        ]);
        $this->createApplicant([
            'name' => 'Other Client',
            'email' => 'other-client@example.com',
            'nrc' => '222222/22/2',
            'contacts' => '0977000222',
            'created_by' => $otherOfficer->id,
            'source' => 'loan_officer',
        ]);

        $this->withSession([
            'staff_id' => $officer->id,
            'staff_role' => 'loan_officer',
        ])->get(route('loan.officer.dashboard', ['search' => '0977000111']))
            ->assertOk()
            ->assertSee('owned-client@example.com')
            ->assertDontSee('other-client@example.com');
    }

    public function test_credit_officer_can_search_all_applications(): void
    {
        $creditOfficer = Admin::create([
            'username' => 'search-credit',
            'password' => 'password123',
            'role' => 'credit_officer',
        ]);
        $this->createApplicant([
            'name' => 'Credit Search Client',
            'email' => 'credit-search@example.com',
            'nrc' => '333333/33/3',
            'contacts' => '0977000333',
        ]);

        $this->withSession([
            'staff_id' => $creditOfficer->id,
            'staff_role' => 'credit_officer',
        ])->get(route('credit.officer.dashboard', ['search' => '333333/33/3']))
            ->assertOk()
            ->assertSee('credit-search@example.com');
    }

    public function test_credit_officer_and_admin_can_view_full_marketer_application_details(): void
    {
        $creditOfficer = Admin::create([
            'username' => 'details-credit',
            'password' => 'password123',
            'role' => 'credit_officer',
        ]);
        $admin = Admin::create([
            'username' => 'details-admin',
            'password' => 'password123',
            'role' => 'admin',
        ]);
        $loanOfficer = Admin::create([
            'username' => 'details-owner',
            'password' => 'password123',
            'role' => 'loan_officer',
        ]);
        $applicant = $this->createApplicant([
            'name' => 'Full Details Client',
            'email' => 'full-details@example.com',
            'nrc' => '444444/44/4',
            'contacts' => '0977000444',
            'created_by' => $loanOfficer->id,
            'date_of_birth' => '1990-01-02',
            'gps_coordinates' => '-15.3875, 28.3228',
            'location' => 'Lusaka',
            'marital_status' => 'Married',
            'spouse_name' => 'Alex Client',
            'business_type' => 'Retail',
            'business_experience_years' => 6,
            'average_daily_sales' => 250.50,
            'business_address' => 'Market Street',
            'public_application_details' => [
                'employer_name' => 'Example Employer',
                'monthly_net_salary' => '12000',
                'next_of_kin_first_name' => 'Sam',
                'next_of_kin_phone' => '0977000555',
                'collateral_description' => 'Shop inventory',
            ],
        ]);

        $this->withSession([
            'staff_id' => $creditOfficer->id,
            'staff_role' => 'credit_officer',
        ])->get(route('application.details', $applicant))
            ->assertOk()
            ->assertSee('GPS coordinates')
            ->assertSee('Married')
            ->assertSee('Alex Client')
            ->assertSee('details-owner')
            ->assertSee('Example Employer')
            ->assertSee('12000')
            ->assertSee('Shop inventory');

        $this->withSession(['admin_id' => $admin->id])
            ->get(route('application.details', $applicant))
            ->assertOk()
            ->assertSee('Full Details Client');

        $otherOfficer = Admin::create([
            'username' => 'not-details-owner',
            'password' => 'password123',
            'role' => 'loan_officer',
        ]);
        $this->withSession([
            'staff_id' => $otherOfficer->id,
            'staff_role' => 'loan_officer',
        ])->get(route('application.details', $applicant))
            ->assertForbidden();
    }

    public function test_loan_officer_cannot_download_another_officers_application_document(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('applicant-documents/other-officer.pdf', 'private document');
        $owner = Admin::create([
            'username' => 'document-owner',
            'password' => 'password123',
            'role' => 'loan_officer',
        ]);
        $otherOfficer = Admin::create([
            'username' => 'document-other',
            'password' => 'password123',
            'role' => 'loan_officer',
        ]);
        $applicant = $this->createApplicant([
            'created_by' => $owner->id,
            'attachment' => 'applicant-documents/other-officer.pdf',
        ]);

        $this->withSession([
            'staff_id' => $otherOfficer->id,
            'staff_role' => 'loan_officer',
        ])->get(route('applicant.document.download', [$applicant, 'attachment']))
            ->assertForbidden();
    }

    private function createApplicant(array $attributes): Applicant
    {
        return Applicant::create(array_merge([
            'name' => 'Applicant',
            'email' => uniqid('applicant-', true).'@example.com',
            'nrc' => '000000/00/0',
            'contacts' => '0977000000',
            'loan_amount' => 5000,
            'loan_duration' => 5,
            'loan_status' => 'PENDING_REVIEW',
            'reg_date' => now()->toDateString(),
        ], $attributes));
    }
}
