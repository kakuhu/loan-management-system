<?php

namespace App\Services;

use App\Models\Applicant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ApplicantDocumentMigration
{
    private const DOCUMENT_FIELDS = [
        'image',
        'attachment',
        'signed_form',
        'nrc_document',
        'collateral_document',
        'recent_payslip',
        'proof_of_address',
        'bank_statement',
    ];

    public function inspect(): array
    {
        $candidates = $this->candidatePaths();
        $sources = [];
        $private = [];
        $missing = [];

        foreach (array_keys($candidates) as $path) {
            $source = $this->publicSource($path);

            if ($source) {
                $sources[$path] = $source;
            } elseif (Storage::disk('local')->exists($path)) {
                $private[] = $path;
            } else {
                $missing[] = $path;
            }
        }

        return [
            'referenced' => count($candidates),
            'public' => $sources,
            'private' => $private,
            'missing' => $missing,
        ];
    }

    public function migrate(bool $keepSources = false): array
    {
        $report = $this->inspect();
        $updatedReferences = 0;
        $deletedSources = 0;
        $sourceDeleteFailures = 0;

        foreach ($report['public'] as $path => $source) {
            $contents = $this->readSource($source);
            $extension = pathinfo($path, PATHINFO_EXTENSION) ?: 'bin';
            $privatePath = app(EncryptedDocumentStorage::class)->storeContents($contents, $extension);

            try {
                $updatedReferences += DB::transaction(function () use ($path, $privatePath): int {
                    $updated = 0;

                    foreach (self::DOCUMENT_FIELDS as $field) {
                        $updated += Applicant::query()
                            ->where($field, $path)
                            ->update([$field => $privatePath]);
                    }

                    return $updated;
                });
            } catch (\Throwable $exception) {
                Storage::disk('local')->delete($privatePath);

                throw $exception;
            }

            if (! $keepSources && ! $this->deleteSource($source)) {
                $sourceDeleteFailures++;

                continue;
            }

            if (! $keepSources) {
                $deletedSources++;
            }
        }

        return [
            'migrated' => count($report['public']),
            'updated_references' => $updatedReferences,
            'already_private' => count($report['private']),
            'missing' => count($report['missing']),
            'deleted_sources' => $deletedSources,
            'source_delete_failures' => $sourceDeleteFailures,
        ];
    }

    private function candidatePaths(): array
    {
        $paths = [];

        foreach (Applicant::query()->get(array_merge(['id'], self::DOCUMENT_FIELDS)) as $applicant) {
            foreach (self::DOCUMENT_FIELDS as $field) {
                $path = $applicant->{$field};

                if (
                    is_string($path)
                    && (str_starts_with($path, 'applicants/') || str_starts_with($path, 'file/'))
                ) {
                    $paths[$path] = true;
                }
            }
        }

        return $paths;
    }

    private function publicSource(string $path): ?array
    {
        if (preg_match('/\Aapplicants\/[A-Za-z0-9._-]+\z/', $path) === 1) {
            if (Storage::disk('public')->exists($path)) {
                return ['disk' => 'public', 'path' => $path];
            }

            return null;
        }

        if (
            preg_match('/\Afile\/[A-Za-z0-9._-]+\z/', $path) === 1
            && File::isFile(public_path($path))
        ) {
            return ['disk' => 'root', 'path' => $path];
        }

        return null;
    }

    private function readSource(array $source): string
    {
        if ($source['disk'] === 'public') {
            $contents = Storage::disk('public')->get($source['path']);

            if (is_string($contents)) {
                return $contents;
            }
        } else {
            $contents = File::get(public_path($source['path']));

            if (is_string($contents)) {
                return $contents;
            }
        }

        throw new RuntimeException('An applicant document could not be read from its public location.');
    }

    private function deleteSource(array $source): bool
    {
        if ($source['disk'] === 'public') {
            return Storage::disk('public')->delete($source['path']);
        }

        return File::delete(public_path($source['path']));
    }
}
