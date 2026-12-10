<?php

namespace App\Services;

use Illuminate\Encryption\Encrypter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EncryptedDocumentStorage
{
    public const PATH_PREFIX = 'applicant-documents-encrypted/';

    private Encrypter $encrypter;

    public function __construct()
    {
        $configuredKey = config('documents.encryption_key');

        if (! is_string($configuredKey) || ! Str::startsWith($configuredKey, 'base64:')) {
            throw new RuntimeException('DOCUMENTS_ENCRYPTION_KEY must be configured as a base64-encoded key.');
        }

        $key = base64_decode(substr($configuredKey, strlen('base64:')), true);

        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('DOCUMENTS_ENCRYPTION_KEY must decode to exactly 32 bytes.');
        }

        $this->encrypter = new Encrypter($key, 'AES-256-CBC');
    }

    public function store(UploadedFile $upload): string
    {
        $extension = $upload->guessExtension() ?: 'bin';

        return $this->storeContents($upload->get(), $extension);
    }

    public function storeContents(string $contents, string $extension): string
    {
        if (preg_match('/\A[a-z0-9]{1,10}\z/i', $extension) !== 1) {
            $extension = 'bin';
        }

        $path = self::PATH_PREFIX.Str::random(40).'.'.$extension.'.enc';
        $encryptedContents = $this->encrypter->encryptString($contents);

        if (! Storage::disk('local')->put($path, $encryptedContents)) {
            throw new RuntimeException('The encrypted document could not be saved.');
        }

        $storedContents = Storage::disk('local')->get($path);
        if (
            ! is_string($storedContents)
            || ! hash_equals(
                hash('sha256', $contents),
                hash('sha256', $this->encrypter->decryptString($storedContents))
            )
        ) {
            Storage::disk('local')->delete($path);

            throw new RuntimeException('The encrypted document failed its storage verification.');
        }

        return $path;
    }

    public function download(string $path, string $document): StreamedResponse
    {
        abort_unless(Str::startsWith($path, self::PATH_PREFIX), 404);

        $filename = substr($path, strlen(self::PATH_PREFIX));
        abort_unless(
            basename($filename) === $filename
                && preg_match('/\A[a-z0-9]{40}\.[a-z0-9]{1,10}\.enc\z/i', $filename) === 1,
            404
        );
        abort_unless(Storage::disk('local')->exists($path), 404);

        $encryptedContents = Storage::disk('local')->get($path);

        if (! is_string($encryptedContents)) {
            throw new RuntimeException('The encrypted document could not be read.');
        }

        $contents = $this->encrypter->decryptString($encryptedContents);
        $extension = pathinfo(substr($filename, 0, -strlen('.enc')), PATHINFO_EXTENSION);

        return response()->streamDownload(
            static function () use ($contents): void {
                echo $contents;
            },
            $document.'.'.$extension,
            [
                'Content-Type' => 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
