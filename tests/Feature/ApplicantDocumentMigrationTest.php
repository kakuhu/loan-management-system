<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Services\EncryptedDocumentStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApplicantDocumentMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['documents.encryption_key' => 'base64:'.base64_encode(str_repeat('m', 32))]);
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_migrates_only_applicant_referenced_public_storage_files(): void
    {
        $path = 'applicants/legacy-document.png';
        Storage::disk('public')->put($path, 'private applicant content');
        Storage::disk('public')->put('loan-form-documents/blank-form.pdf', 'public form');
        $applicant = $this->createApplicant([
            'image' => $path,
            'attachment' => $path,
        ]);

        $this->artisan('applicants:migrate-public-documents', ['--apply' => true])
            ->assertExitCode(0);

        $applicant->refresh();
        $this->assertSame($applicant->image, $applicant->attachment);
        $this->assertStringStartsWith(EncryptedDocumentStorage::PATH_PREFIX, $applicant->image);
        Storage::disk('local')->assertExists($applicant->image);
        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertExists('loan-form-documents/blank-form.pdf');
    }

    public function test_migrates_a_referenced_file_from_the_public_root(): void
    {
        $path = 'file/migration-test-'.Str::random(12).'.png';
        $absolutePath = public_path($path);
        File::ensureDirectoryExists(dirname($absolutePath));
        File::put($absolutePath, 'legacy applicant image');

        try {
            $applicant = $this->createApplicant(['image' => $path]);

            $this->artisan('applicants:migrate-public-documents', ['--apply' => true])
                ->assertExitCode(0);

            $applicant->refresh();
            $this->assertStringStartsWith(EncryptedDocumentStorage::PATH_PREFIX, $applicant->image);
            Storage::disk('local')->assertExists($applicant->image);
            $this->assertFileDoesNotExist($absolutePath);
        } finally {
            File::delete($absolutePath);
        }
    }

    private function createApplicant(array $attributes = []): Applicant
    {
        return Applicant::create(array_merge([
            'name' => 'Migration Applicant',
            'email' => 'migration@example.com',
            'nrc' => 'migration-nrc',
            'contacts' => '0977000000',
            'loan_amount' => 1000,
            'loan_duration' => 1,
            'loan_status' => 'PENDING_REVIEW',
            'reg_date' => now()->toDateString(),
        ], $attributes));
    }
}
