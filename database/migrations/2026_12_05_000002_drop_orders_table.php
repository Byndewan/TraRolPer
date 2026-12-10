<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel orders hanya dipakai oleh integrasi Midtrans (snap_token) yang sudah dihapus.
     */
    public function up(): void
    {
        Schema::dropIfExists('orders');
    }

    public function down(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 16);
            $table->decimal('total_price', 10, 2);
            $table->enum('payment_status', ['1', '2', '3'])->comment('1=pending, 2=paid, 3=expired');
            $table->string('snap_token', 36)->nullable();
            $table->timestamps();
        });
    }
};
