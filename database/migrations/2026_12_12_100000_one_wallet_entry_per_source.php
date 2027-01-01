<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F20: the wallet ledger can never pay the same sale, rental, deposit refund or payout twice. PostgreSQL
 * enforces it, so even two requests racing each other cannot credit one order twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX wallet_transactions_one_per_source
                ON wallet_transactions (type, source_type, source_id)
                WHERE source_type IS NOT NULL AND type IN ('sale_credit', 'rental_credit', 'deposit_refund', 'payout')
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS wallet_transactions_one_per_source');
    }
};
