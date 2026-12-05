<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('admins', 'email')) {
            Schema::table('admins', function (Blueprint $table) {
                $table->string('email')->nullable()->unique()->after('username');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('admins', 'email')) {
            Schema::table('admins', function (Blueprint $table) {
                $table->dropUnique(['email']);
                $table->dropColumn('email');
            });
        }
    }
};
