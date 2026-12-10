<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Waktu token reset password dibuat, dipakai untuk masa berlaku link reset.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('token_created_at')->nullable()->after('token');
        });

        Schema::table('admins', function (Blueprint $table) {
            $table->timestamp('token_created_at')->nullable()->after('token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('token_created_at');
        });

        Schema::table('admins', function (Blueprint $table) {
            $table->dropColumn('token_created_at');
        });
    }
};
