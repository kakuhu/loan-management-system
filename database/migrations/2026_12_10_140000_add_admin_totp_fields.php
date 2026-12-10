<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            if (! Schema::hasColumn('admins', 'totp_secret')) {
                $table->text('totp_secret')->nullable();
            }

            if (! Schema::hasColumn('admins', 'totp_confirmed_at')) {
                $table->timestamp('totp_confirmed_at')->nullable();
            }

            if (! Schema::hasColumn('admins', 'totp_last_used_step')) {
                $table->unsignedBigInteger('totp_last_used_step')->nullable();
            }

            if (! Schema::hasColumn('admins', 'mfa_recovery_codes')) {
                $table->longText('mfa_recovery_codes')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            foreach (['totp_secret', 'totp_confirmed_at', 'totp_last_used_step', 'mfa_recovery_codes'] as $column) {
                if (Schema::hasColumn('admins', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
