<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\LoanFormDocument;
use App\Services\ApplicantAccess;
use App\Services\AuditLogger;
use App\Services\EncryptedDocumentStorage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ApplicantDocumentController extends Controller
{
    public function downloadCollateralForm()
    {
        $document = LoanFormDocument::query()->first();

        abort_unless(
            $document
                && (Storage::disk('local')->exists($document->path) || Storage::disk('public')->exists($document->path)),
            404
        );

        $disk = Storage::disk('local')->exists($document->path) ? 'local' : 'public';

        return Storage::disk($disk)->download($document->path, $document->original_name);
    }

    public function downloadApplicantDocument(Applicant $applicant, string $document, ApplicantAccess $access)
    {
        abort_unless($access->canView($applicant), 403);

        $allowedDocuments = [
            'nrc_document',
            'collateral_document',
            'recent_payslip',
            'proof_of_address',
            'bank_statement',
            'signed_form',
            'attachment',
            'image',
        ];

        abort_unless(in_array($document, $allowedDocuments, true), 404);

        $path = $applicant->{$document};

        abort_unless($path, 404);

        app(AuditLogger::class)->record('applicant_document_download_requested', 'applicant', $applicant->id, [
            'document_type' => $document,
        ]);

        if (Str::startsWith($path, EncryptedDocumentStorage::PATH_PREFIX)) {
            return app(EncryptedDocumentStorage::class)->download($path, $document);
        }

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->download($path);
        }

        if (Str::startsWith($path, 'file/')) {
            abort_unless(
                basename($path) === substr($path, strlen('file/'))
                    && file_exists(public_path($path)),
                404
            );

            return response()->download(public_path($path));
        }

        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->download($path);
    }
}
