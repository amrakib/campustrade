<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F20: two more ways money reaches a wallet: a refund (cancelled order, rental or session, or a payment that came too
 * late) and a service provider's earnings. Each can happen once per source, like the others.
 * F11: a rental that is back (returned) no longer blocks its dates, so an early return frees the rest of them.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->walletTypes(['sale_credit', 'rental_credit', 'service_credit', 'deposit_refund', 'refund', 'payout', 'adjustment']);
        $this->onePerSource(['sale_credit', 'rental_credit', 'service_credit', 'deposit_refund', 'refund', 'payout']);
        $this->noOverlapUnless(['cancelled', 'returned']);
    }

    public function down(): void
    {
        $this->walletTypes(['sale_credit', 'rental_credit', 'deposit_refund', 'payout', 'adjustment']);
        $this->onePerSource(['sale_credit', 'rental_credit', 'deposit_refund', 'payout']);
        $this->noOverlapUnless(['cancelled']);
    }

    private function walletTypes(array $types): void
    {
        DB::statement('ALTER TABLE wallet_transactions DROP CONSTRAINT wallet_transactions_type_check');
        DB::statement("ALTER TABLE wallet_transactions ADD CONSTRAINT wallet_transactions_type_check CHECK (type IN ({$this->quoted($types)}))");
    }

    private function onePerSource(array $types): void
    {
        DB::statement('DROP INDEX wallet_transactions_one_per_source');
        DB::statement("CREATE UNIQUE INDEX wallet_transactions_one_per_source ON wallet_transactions (type, source_type, source_id)
            WHERE source_type IS NOT NULL AND type IN ({$this->quoted($types)})");
    }

    private function noOverlapUnless(array $statuses): void
    {
        DB::statement('ALTER TABLE rentals DROP CONSTRAINT rentals_no_overlap');
        DB::statement("ALTER TABLE rentals ADD CONSTRAINT rentals_no_overlap
            EXCLUDE USING gist (listing_id WITH =, period WITH &&) WHERE (status NOT IN ({$this->quoted($statuses)}))");
    }

    private function quoted(array $values): string
    {
        return "'".implode("', '", $values)."'";
    }
};
