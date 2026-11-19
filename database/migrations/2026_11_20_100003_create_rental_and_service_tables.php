<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rentals, services and wishlists: F11 rental booking, F12 return/deposit, F13 service slots, F14 wishlist.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->restrictOnDelete();
            $table->foreignId('renter_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('daily_rate', 10, 2)->comment('snapshot');
            $table->decimal('rental_amount', 10, 2)->comment('daily_rate x days');
            $table->decimal('deposit_amount', 10, 2)->comment('snapshot');
            $table->enum('status', ['pending_payment', 'confirmed', 'active', 'returned', 'cancelled'])->default('pending_payment');
            $table->timestampTz('picked_up_at')->nullable();
            $table->timestampTz('returned_at')->nullable();
            $table->unsignedSmallInteger('late_days')->default(0);
            $table->decimal('late_fee', 10, 2)->default(0);
            $table->decimal('damage_fee', 10, 2)->default(0);
            $table->text('damage_notes')->nullable();
            $table->decimal('deposit_refund', 10, 2)->nullable();
            $table->timestampTz('settled_at')->nullable();
            $table->timestampsTz();

            $table->index(['renter_id', 'status']);
        });

        // F11: no two non-cancelled rentals of the same listing may overlap, enforced by PostgreSQL
        // even under concurrent requests. Dates are inclusive: '[]' means start and end day both count.
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
        DB::statement(<<<'SQL'
            ALTER TABLE rentals
                ADD COLUMN period daterange GENERATED ALWAYS AS (
                    CASE WHEN end_date >= start_date THEN daterange(start_date, end_date, '[]') END
                ) STORED,
                ADD CONSTRAINT rentals_dates_ordered CHECK (end_date >= start_date),
                ADD CONSTRAINT rentals_amounts_non_negative CHECK (
                    daily_rate >= 0 AND rental_amount >= 0 AND deposit_amount >= 0
                    AND late_fee >= 0 AND damage_fee >= 0
                ),
                ADD CONSTRAINT rentals_refund_within_deposit
                    CHECK (deposit_refund IS NULL OR deposit_refund BETWEEN 0 AND deposit_amount),
                ADD CONSTRAINT rentals_no_overlap
                    EXCLUDE USING gist (listing_id WITH =, period WITH &&)
                    WHERE (status <> 'cancelled')
        SQL);

        Schema::create('service_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('day_of_week')->comment('0 = Sunday … 6 = Saturday');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique(['listing_id', 'day_of_week', 'start_time']);
        });
        DB::statement(<<<'SQL'
            ALTER TABLE service_slots
                ADD CONSTRAINT service_slots_day_range CHECK (day_of_week BETWEEN 0 AND 6),
                ADD CONSTRAINT service_slots_times_ordered CHECK (end_time > start_time)
        SQL);

        Schema::create('service_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_slot_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('session_date');
            $table->timestampTz('starts_at');
            $table->decimal('price', 10, 2)->default(0);
            $table->enum('status', ['booked', 'completed', 'cancelled', 'no_show'])->default('booked');
            $table->string('meeting_url')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampsTz();

            $table->index(['student_id', 'starts_at']);
        });
        DB::statement('ALTER TABLE service_bookings ADD CONSTRAINT service_bookings_price_non_negative CHECK (price >= 0)');
        // F13: one student per slot occurrence; cancelled bookings free the slot.
        DB::statement("CREATE UNIQUE INDEX service_bookings_one_per_slot_date ON service_bookings (service_slot_id, session_date) WHERE status <> 'cancelled'");

        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->timestampsTz();

            $table->unique(['user_id', 'listing_id']);
            $table->index('listing_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlists');
        Schema::dropIfExists('service_bookings');
        Schema::dropIfExists('service_slots');
        Schema::dropIfExists('rentals');
    }
};
