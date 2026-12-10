<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema hasil dump SQL tidak punya kolom remember_token, padahal login
 * "ingat saya" (termasuk login Google) membutuhkannya.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'admins'] as $table) {
            if (!Schema::hasColumn($table, 'remember_token')) {
                Schema::table($table, fn (Blueprint $t) => $t->rememberToken());
            }
        }
    }

    public function down(): void
    {
        foreach (['users', 'admins'] as $table) {
            if (Schema::hasColumn($table, 'remember_token')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropRememberToken());
            }
        }
    }
};
