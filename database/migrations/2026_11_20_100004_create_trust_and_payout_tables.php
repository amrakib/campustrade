<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Trust, communication and payouts: F16 messaging, F17 notifications, F18 reviews,
 * F19 reports + admin audit log, F20 wallets and payouts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->timestampTz('last_message_at')->nullable();
            $table->timestampsTz();

            $table->unique(['listing_id', 'buyer_id']);
            $table->index(['buyer_id', 'last_message_at']);
            $table->index(['seller_id', 'last_message_at']);
        });
        DB::statement('ALTER TABLE conversations ADD CONSTRAINT conversations_buyer_is_not_seller CHECK (buyer_id <> seller_id)');

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestampTz('read_at')->nullable();
            $table->timestampsTz();

            $table->index(['conversation_id', 'created_at']);
        });

        // Laravel database notifications (F17), with jsonb data.
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type');
            $table->unsignedBigInteger('notifiable_id');
            $table->jsonb('data');
            $table->timestampTz('read_at')->nullable();
            $table->timestampsTz();

            $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->string('reviewable_type');
            $table->unsignedBigInteger('reviewable_id');
            $table->unsignedSmallInteger('rating');
            $table->text('comment')->nullable();
            $table->timestampsTz();

            // F18: one review per completed transaction per reviewer.
            $table->unique(['reviewable_type', 'reviewable_id', 'reviewer_id']);
            $table->index('seller_id');
        });
        DB::statement(<<<'SQL'
            ALTER TABLE reviews
                ADD CONSTRAINT reviews_rating_range CHECK (rating BETWEEN 1 AND 5),
                ADD CONSTRAINT reviews_not_self CHECK (reviewer_id <> seller_id)
        SQL);

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->string('reportable_type');
            $table->unsignedBigInteger('reportable_id');
            $table->enum('reason', ['scam', 'prohibited', 'offensive', 'spam', 'other']);
            $table->text('details')->nullable();
            $table->enum('status', ['open', 'dismissed', 'actioned'])->default('open');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('resolved_at')->nullable();
            $table->timestampsTz();

            $table->index(['reportable_type', 'reportable_id']);
            $table->index(['status', 'created_at']);
        });
        // One open report per reporter per target.
        DB::statement("CREATE UNIQUE INDEX reports_one_open_per_target ON reports (reporter_id, reportable_type, reportable_id) WHERE status = 'open'");

        Schema::create('admin_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('report_id')->nullable()->constrained()->restrictOnDelete();
            $table->enum('action', ['dismiss', 'warn', 'remove_listing', 'suspend', 'unsuspend', 'approve_payout', 'reject_payout']);
            $table->string('target_type');
            $table->unsignedBigInteger('target_id');
            $table->text('note')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['target_type', 'target_id']);
            $table->index('created_at');
        });
        // F19: the audit log is append-only; PostgreSQL rejects updates and deletes.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION admin_actions_append_only() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'admin_actions is append-only';
            END;
            $$;
            CREATE TRIGGER admin_actions_no_update_delete
                BEFORE UPDATE OR DELETE ON admin_actions
                FOR EACH ROW EXECUTE FUNCTION admin_actions_append_only();
        SQL);

        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('balance', 12, 2)->default(0);
            $table->timestampsTz();
        });
        DB::statement('ALTER TABLE wallets ADD CONSTRAINT wallets_balance_non_negative CHECK (balance >= 0)');

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['sale_credit', 'rental_credit', 'deposit_refund', 'payout', 'adjustment']);
            $table->decimal('amount', 12, 2)->comment('signed: credits positive, payouts negative');
            $table->decimal('balance_after', 12, 2);
            $table->nullableMorphs('source');
            $table->string('description')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['wallet_id', 'created_at']);
        });
        DB::statement(<<<'SQL'
            ALTER TABLE wallet_transactions
                ADD CONSTRAINT wallet_transactions_amount_non_zero CHECK (amount <> 0),
                ADD CONSTRAINT wallet_transactions_balance_non_negative CHECK (balance_after >= 0)
        SQL);

        Schema::create('payout_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->enum('method', ['bkash', 'nagad', 'bank']);
            $table->string('account_number', 40);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('reviewed_at')->nullable();
            $table->text('note')->nullable();
            $table->timestampsTz();

            $table->index(['status', 'created_at']);
        });
        DB::statement('ALTER TABLE payout_requests ADD CONSTRAINT payout_requests_amount_positive CHECK (amount > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('payout_requests');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('admin_actions');
        DB::unprepared('DROP FUNCTION IF EXISTS admin_actions_append_only()');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
    }
};
