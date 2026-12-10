<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pembayaran bertahap (DP + pelunasan), riwayat transaksi per booking,
     * gateway Duitku, booking manual oleh admin.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('payment_plan', 10)->default('full')->after('payment_method')->comment('full / dp');
            $table->decimal('dp_amount', 15, 2)->nullable()->after('payment_plan');
            $table->decimal('amount_paid', 15, 2)->default(0)->after('dp_amount')->comment('total dana yang sudah diterima');
            $table->timestamp('balance_due_at')->nullable()->after('expires_at')->comment('batas pelunasan untuk booking DP');
            $table->timestamp('balance_reminder_sent_at')->nullable()->after('reminder_sent_at');
            $table->unsignedBigInteger('created_by_admin_id')->nullable()->after('user_id');
        });

        // Booking lama yang sudah lunas: anggap seluruh total sudah diterima
        DB::table('bookings')
            ->whereIn('payment_status', ['Completed', 'Refund Requested', 'Refunded', 'confirm'])
            ->update(['amount_paid' => DB::raw('CAST(paid_amount AS DECIMAL(15,2))')]);

        Schema::create('booking_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('code', 50)->unique()->comment('ID transaksi yang dikirim ke gateway');
            $table->string('type', 10)->comment('full / dp / balance');
            $table->string('method', 20)->comment('Cash / Transfer / Stripe / Duitku');
            $table->decimal('amount', 15, 2);
            $table->string('status', 15)->default('pending')->comment('pending / paid / failed / expired');
            $table->string('reference')->nullable()->comment('referensi gateway / id sesi Stripe');
            $table->string('external_id')->nullable()->comment('payment intent Stripe');
            $table->text('checkout_url')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedBigInteger('admin_id')->nullable()->comment('admin yang mencatat pembayaran manual');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index('reference');
            $table->index(['booking_id', 'status']);
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('dp_percent')->default(30)->comment('persentase DP; 0 = DP dimatikan');
            $table->unsignedInteger('balance_due_days')->default(14)->comment('pelunasan paling lambat H-n sebelum tur');
        });
    }

    public function down(): void
    {
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn(['dp_percent', 'balance_due_days']));
        Schema::dropIfExists('booking_payments');
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['payment_plan', 'dp_amount', 'amount_paid', 'balance_due_at', 'balance_reminder_sent_at', 'created_by_admin_id']);
        });
    }
};
