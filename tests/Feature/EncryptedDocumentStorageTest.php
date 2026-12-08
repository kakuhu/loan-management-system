<?php

namespace Tests\Feature;

use App\Services\EncryptedDocumentStorage;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class EncryptedDocumentStorageTest extends TestCase
{
    public function test_document_storage_requires_a_dedicated_encryption_key(): void
    {
        config(['documents.encryption_key' => null]);

        $this->expectException(RuntimeException::class);

        app(EncryptedDocumentStorage::class);
    }

    public function test_documents_cannot_be_decrypted_with_a_different_key(): void
    {
        Storage::fake('local');
        config(['documents.encryption_key' => 'base64:'.base64_encode(str_repeat('a', 32))]);

        $path = app(EncryptedDocumentStorage::class)
            ->store(UploadedFile::fake()->createWithContent('document.txt', 'private contents'));

        config(['documents.encryption_key' => 'base64:'.base64_encode(str_repeat('b', 32))]);

        $this->expectException(DecryptException::class);

        app(EncryptedDocumentStorage::class)->download($path, 'document');
    }
}
