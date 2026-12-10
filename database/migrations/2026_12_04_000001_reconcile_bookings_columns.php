<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyamakan skema instalasi baru dengan database yang sudah berjalan:
     * migration awal membuat kolom `check_url` (di database lama sudah bernama `checkout_url`)
     * dan `order_id` wajib diisi padahal booking tunai tidak punya order id.
     * Idempoten: tidak mengubah apa pun bila skema sudah sesuai.
     */
    public function up(): void
    {
        if (Schema::hasColumn('bookings', 'check_url') && !Schema::hasColumn('bookings', 'checkout_url')) {
            Schema::table('bookings', fn (Blueprint $table) => $table->renameColumn('check_url', 'checkout_url'));
        }

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('order_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Tidak dikembalikan: skema lama tidak cocok dengan kode aplikasi.
    }
};
