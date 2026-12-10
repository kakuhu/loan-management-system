<?php

namespace App\Services;

use App\Models\Admin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class AdminMfaService
{
    public function __construct(private Google2FA $totp)
    {
    }

    public function provision(Admin $admin): array
    {
        $secret = $this->totp->generateSecretKey();
        $recoveryCodes = $this->generateRecoveryCodes();

        $admin->forceFill([
            'totp_secret' => $secret,
            'totp_confirmed_at' => now(),
            'totp_last_used_step' => null,
            'mfa_recovery_codes' => $this->hashRecoveryCodes($recoveryCodes),
        ])->save();

        return [
            'secret' => $secret,
            'provisioning_uri' => $this->totp->getQRCodeUrl(
                config('app.name'),
                $admin->email ?: $admin->username,
                $secret
            ),
            'recovery_codes' => $recoveryCodes,
        ];
    }

    public function verifyTotp(Admin $admin, string $code): bool
    {
        if (
            ! $admin->totp_confirmed_at
            || ! is_string($admin->totp_secret)
            || preg_match('/\A[0-9]{6}\z/', $code) !== 1
        ) {
            return false;
        }

        return DB::transaction(function () use ($admin, $code): bool {
            $lockedAdmin = Admin::query()->lockForUpdate()->find($admin->id);

            if (! $lockedAdmin || ! $lockedAdmin->totp_confirmed_at || ! $lockedAdmin->totp_secret) {
                return false;
            }

            $oldStep = $lockedAdmin->totp_last_used_step ?? -1;
            $verifiedStep = $this->totp->verifyKeyNewer(
                $lockedAdmin->totp_secret,
                $code,
                $oldStep,
                1
            );

            if (! is_int($verifiedStep)) {
                return false;
            }

            $lockedAdmin->totp_last_used_step = $verifiedStep;
            $lockedAdmin->save();

            return true;
        });
    }

    public function consumeRecoveryCode(Admin $admin, string $code): bool
    {
        $normalizedCode = $this->normalizeRecoveryCode($code);
        if ($normalizedCode === '') {
            return false;
        }

        return DB::transaction(function () use ($admin, $normalizedCode): bool {
            $lockedAdmin = Admin::query()->lockForUpdate()->find($admin->id);
            $recoveryCodes = $lockedAdmin?->mfa_recovery_codes;

            if (! is_array($recoveryCodes)) {
                return false;
            }

            foreach ($recoveryCodes as $index => $hashedCode) {
                if (is_string($hashedCode) && Hash::check($normalizedCode, $hashedCode)) {
                    unset($recoveryCodes[$index]);
                    $lockedAdmin->mfa_recovery_codes = array_values($recoveryCodes);
                    $lockedAdmin->save();

                    return true;
                }
            }

            return false;
        });
    }

    private function generateRecoveryCodes(): array
    {
        return array_map(
            static fn (): string => Str::upper(Str::random(20)),
            range(1, 10)
        );
    }

    private function hashRecoveryCodes(array $recoveryCodes): array
    {
        return array_map(
            fn (string $code): string => Hash::make($this->normalizeRecoveryCode($code)),
            $recoveryCodes
        );
    }

    private function normalizeRecoveryCode(string $code): string
    {
        return preg_replace('/[^A-Z0-9]/', '', Str::upper(trim($code))) ?? '';
    }
}
