<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Listings and discovery: F1 listings, F2 search, F3 wanted requests, F4 expiry, F5 viewing history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('slug', 60)->unique();
            $table->timestampsTz();
        });

        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['sale', 'rent', 'service']);
            $table->string('title', 120);
            $table->text('description');
            $table->enum('condition', ['new', 'like_new', 'good', 'fair', 'poor'])->nullable();
            $table->decimal('price', 10, 2)->nullable()->comment('sale price, or per-session fee for services');
            $table->decimal('daily_rate', 10, 2)->nullable()->comment('rent only');
            $table->decimal('deposit_amount', 10, 2)->nullable()->comment('rent only');
            $table->enum('status', ['active', 'reserved', 'sold', 'withdrawn', 'expired', 'removed'])->default('active');
            $table->timestampTz('reserved_until')->nullable()->comment('F7 checkout hold');
            $table->string('pickup_location', 120)->nullable();
            $table->timestampTz('expires_at')->nullable()->comment('F4');
            $table->timestampTz('expiry_reminded_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->timestampsTz();

            $table->index(['status', 'category_id']);
            $table->index(['status', 'price']);
            $table->index(['status', 'type']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE listings
                ADD CONSTRAINT listings_money_non_negative
                    CHECK (coalesce(price, 0) >= 0 AND coalesce(daily_rate, 0) >= 0 AND coalesce(deposit_amount, 0) >= 0),
                ADD CONSTRAINT listings_fields_match_type CHECK (
                    (type = 'sale'    AND price IS NOT NULL AND condition IS NOT NULL)
                 OR (type = 'rent'    AND daily_rate IS NOT NULL AND deposit_amount IS NOT NULL AND condition IS NOT NULL)
                 OR (type = 'service' AND price IS NOT NULL)
                ),
                ADD COLUMN search_vector tsvector GENERATED ALWAYS AS (
                    setweight(to_tsvector('english', coalesce(title, '')), 'A') ||
                    setweight(to_tsvector('english', coalesce(description, '')), 'B')
                ) STORED
        SQL);
        DB::statement('CREATE INDEX listings_search_vector_gin ON listings USING gin (search_vector)');
        DB::statement("CREATE INDEX listings_active_expires_at ON listings (expires_at) WHERE status = 'active'");

        Schema::create('listing_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('position');
            $table->timestampsTz();

            $table->unique(['listing_id', 'position']);
        });
        // Unique (listing_id, position) + position 0..4 caps a listing at 5 images (F1).
        DB::statement('ALTER TABLE listing_images ADD CONSTRAINT listing_images_position_range CHECK (position BETWEEN 0 AND 4)');

        Schema::create('wanted_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('keywords', 200);
            $table->decimal('max_price', 10, 2)->nullable();
            $table->enum('status', ['open', 'fulfilled', 'closed', 'expired'])->default('open');
            $table->timestampTz('expires_at');
            $table->timestampsTz();

            $table->index(['status', 'category_id']);
        });
        DB::statement('ALTER TABLE wanted_requests ADD CONSTRAINT wanted_requests_max_price_positive CHECK (max_price IS NULL OR max_price > 0)');

        Schema::create('listing_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('view_count')->default(1);
            $table->timestampTz('last_viewed_at');

            $table->unique(['user_id', 'listing_id']);
            $table->index(['user_id', 'last_viewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_views');
        Schema::dropIfExists('wanted_requests');
        Schema::dropIfExists('listing_images');
        Schema::dropIfExists('listings');
        Schema::dropIfExists('categories');
    }
};
