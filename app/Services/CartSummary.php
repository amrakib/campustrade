<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * F6: a student's cart, grouped by seller (F7 checkout makes one order per seller).
 * Money is integer poisha (Tk × 100) so totals are exact; only available items count.
 */
final class CartSummary
{
    /**
     * @param  Collection<int, array{seller: User, items: Collection, subtotal: int}>  $groups
     */
    public function __construct(
        public readonly Collection $groups,
        public readonly int $total,
        public readonly int $itemCount,
        public readonly int $availableCount,
        public readonly int $availableSellerCount,
    ) {}

    public function isEmpty(): bool
    {
        return $this->itemCount === 0;
    }

    /** A numeric(10,2) string such as "1800.50" → 180050. The one place prices become integer poisha. */
    public static function poisha(string|float|null $decimal): int
    {
        return (int) round(((float) $decimal) * 100);
    }

    /** A numeric(10,2) string such as "1800.50" → "Tk 1,800.50". */
    public static function moneyFromDecimal(string|float|null $decimal): string
    {
        return self::money(self::poisha($decimal));
    }

    /** 180050 → "Tk 1,800.50", 75000 → "Tk 750". */
    public static function money(int $poisha): string
    {
        $decimals = $poisha % 100 === 0 ? 0 : 2;

        return 'Tk '.number_format($poisha / 100, $decimals);
    }
}
