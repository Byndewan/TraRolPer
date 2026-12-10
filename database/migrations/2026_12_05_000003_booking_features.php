<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fitur booking: harga anak, voucher, data peserta, pembatalan/refund,
     * kedaluwarsa pembayaran, pengingat, daftar tunggu, moderasi review, login Google.
     */
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->decimal('child_price', 15, 2)->nullable()->after('price');
            $table->unsignedBigInteger('view_count')->default(0)->after('total_score');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('adult_count')->default(0)->after('total_person');
            $table->unsignedInteger('child_count')->default(0)->after('adult_count');
            $table->decimal('subtotal', 15, 2)->nullable()->after('child_count');
            $table->unsignedBigInteger('voucher_id')->nullable()->after('subtotal');
            $table->decimal('discount_amount', 15, 2)->default(0)->after('voucher_id');
            $table->string('stripe_payment_intent')->nullable()->after('checkout_url');
            $table->timestamp('expires_at')->nullable()->after('stripe_payment_intent');
            $table->timestamp('paid_at')->nullable()->after('expires_at');
            $table->timestamp('cancelled_at')->nullable()->after('paid_at');
            $table->text('cancel_reason')->nullable()->after('cancelled_at');
            $table->timestamp('reminder_sent_at')->nullable()->after('cancel_reason');
            $table->unique('invoice_no');
            $table->index('order_id');
            $table->index(['tour_id', 'payment_status']);
        });

        // booking lama: semua peserta dianggap dewasa
        DB::table('bookings')->update(['adult_count' => DB::raw('total_person')]);

        Schema::create('booking_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('name');
            $table->string('id_number', 50)->nullable()->comment('NIK / nomor paspor');
            $table->string('type', 10)->default('adult')->comment('adult / child');
            $table->timestamps();
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('description')->nullable();
            $table->string('type', 10)->default('percent')->comment('percent / fixed');
            $table->decimal('value', 15, 2);
            $table->decimal('max_discount', 15, 2)->nullable();
            $table->decimal('min_purchase', 15, 2)->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tour_waitlists', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tour_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('total_person')->default(1);
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();
            $table->unique(['tour_id', 'user_id']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            // review lama dianggap sudah disetujui; review baru menunggu moderasi
            $table->string('status', 20)->default('approved')->after('comment');
            $table->text('admin_reply')->nullable()->after('status');
            $table->timestamp('replied_at')->nullable()->after('admin_reply');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedInteger('cancellation_days')->default(7)->comment('batas pembatalan: H-n sebelum tur');
            $table->unsignedInteger('payment_expiry_hours')->default(24)->comment('batas waktu pembayaran booking');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id')->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('google_id'));
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn(['cancellation_days', 'payment_expiry_hours']));
        Schema::table('reviews', fn (Blueprint $table) => $table->dropColumn(['status', 'admin_reply', 'replied_at']));
        Schema::dropIfExists('tour_waitlists');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('booking_participants');
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['invoice_no']);
            $table->dropIndex(['order_id']);
            $table->dropIndex(['tour_id', 'payment_status']);
            $table->dropColumn([
                'adult_count', 'child_count', 'subtotal', 'voucher_id', 'discount_amount',
                'stripe_payment_intent', 'expires_at', 'paid_at', 'cancelled_at', 'cancel_reason', 'reminder_sent_at',
            ]);
        });
        Schema::table('packages', fn (Blueprint $table) => $table->dropColumn(['child_price', 'view_count']));
    }
};
