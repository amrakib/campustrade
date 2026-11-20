<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Buying flow: F6 cart, F7 checkout/payment, F8 order lifecycle, F9 offers, F10 meetups,
 * plus F15 coupons (referenced by payments).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->timestampsTz();

            $table->unique(['user_id', 'listing_id']);
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->enum('discount_type', ['percent', 'fixed']);
            $table->decimal('discount_value', 10, 2);
            $table->decimal('max_discount', 10, 2)->nullable()->comment('cap for percent coupons');
            $table->decimal('min_order_amount', 10, 2)->default(0);
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->unsignedInteger('usage_limit')->nullable()->comment('null = unlimited');
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });
        DB::statement(<<<'SQL'
            ALTER TABLE coupons
                ADD CONSTRAINT coupons_code_uppercase CHECK (code = upper(code)),
                ADD CONSTRAINT coupons_value_valid CHECK (
                    discount_value > 0 AND (discount_type <> 'percent' OR discount_value <= 100)
                ),
                ADD CONSTRAINT coupons_amounts_non_negative
                    CHECK (min_order_amount >= 0 AND (max_discount IS NULL OR max_discount > 0)),
                ADD CONSTRAINT coupons_dates_ordered CHECK (ends_at > starts_at),
                ADD CONSTRAINT coupons_usage_within_limit CHECK (usage_limit IS NULL OR used_count <= usage_limit)
        SQL);

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->enum('purpose', ['checkout', 'rental', 'service']);
            $table->string('tran_id', 64)->unique()->comment('SSLCommerz transaction id');
            $table->string('val_id', 64)->nullable()->comment('SSLCommerz validation id');
            $table->decimal('subtotal', 10, 2);
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['initiated', 'paid', 'failed', 'cancelled', 'expired'])->default('initiated');
            $table->timestampTz('expires_at')->comment('F7 hold window');
            $table->timestampTz('paid_at')->nullable();
            $table->jsonb('gateway_payload')->nullable();
            $table->timestampsTz();

            $table->index(['status', 'expires_at']);
        });
        DB::statement(<<<'SQL'
            ALTER TABLE payments
                ADD CONSTRAINT payments_amounts_valid CHECK (
                    subtotal >= 0 AND discount_amount >= 0 AND discount_amount <= subtotal
                    AND amount = subtotal - discount_amount
                )
        SQL);

        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->decimal('counter_amount', 10, 2)->nullable();
            $table->enum('status', ['pending', 'countered', 'accepted', 'rejected', 'expired', 'withdrawn', 'used'])->default('pending');
            $table->timestampTz('expires_at')->comment('F9: +48 h');
            $table->timestampTz('responded_at')->nullable();
            $table->timestampsTz();

            $table->index(['status', 'expires_at']);
            $table->index(['listing_id', 'status']);
        });
        DB::statement('ALTER TABLE offers ADD CONSTRAINT offers_amounts_positive CHECK (amount > 0 AND (counter_amount IS NULL OR counter_amount > 0))');
        // One open negotiation per buyer per listing.
        DB::statement("CREATE UNIQUE INDEX offers_one_open_per_buyer ON offers (listing_id, buyer_id) WHERE status IN ('pending', 'countered')");

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['pending_payment', 'placed', 'confirmed', 'handed_over', 'completed', 'cancelled'])->default('pending_payment');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('commission_amount', 10, 2)->default(0);
            $table->string('handover_code_hash')->nullable()->comment('F10 one-time code, hashed');
            $table->unsignedSmallInteger('handover_attempts')->default(0);
            $table->timestampTz('handover_locked_at')->nullable();
            $table->timestampTz('handed_over_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestampsTz();

            $table->index(['buyer_id', 'status']);
            $table->index(['seller_id', 'status']);
        });
        DB::statement(<<<'SQL'
            ALTER TABLE orders
                ADD CONSTRAINT orders_buyer_is_not_seller CHECK (buyer_id <> seller_id),
                ADD CONSTRAINT orders_amounts_valid CHECK (subtotal >= 0 AND commission_amount >= 0 AND commission_amount <= subtotal)
        SQL);

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained()->restrictOnDelete();
            $table->foreignId('offer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 120)->comment('snapshot');
            $table->decimal('price', 10, 2)->comment('snapshot: listing price or accepted offer');
            $table->timestampsTz();

            $table->unique(['order_id', 'listing_id']);
            $table->index('listing_id');
        });
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_price_non_negative CHECK (price >= 0)');

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->enum('from_status', ['pending_payment', 'placed', 'confirmed', 'handed_over', 'completed', 'cancelled'])->nullable();
            $table->enum('to_status', ['pending_payment', 'placed', 'confirmed', 'handed_over', 'completed', 'cancelled']);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete()->comment('null = system');
            $table->string('note')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['order_id', 'created_at']);
        });

        Schema::create('meetups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('proposed_by')->constrained('users')->cascadeOnDelete();
            $table->string('location', 150);
            $table->timestampTz('scheduled_at');
            $table->enum('status', ['proposed', 'agreed', 'cancelled'])->default('proposed');
            $table->timestampTz('agreed_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meetups');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('offers');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('cart_items');
    }
};
