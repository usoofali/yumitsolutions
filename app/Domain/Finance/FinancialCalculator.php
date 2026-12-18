<?php

namespace App\Domain\Finance;

use InvalidArgumentException;

class FinancialCalculator
{
    /**
     * Compute exact 2-decimal totals from itemized lines using integer minor units (cents/kobo).
     *
     * @param  array<int, array{service_id?: int|null, description: string, quantity: numeric-string|int|float, unit_price: numeric-string|int|float}>  $items
     * @return array{
     *     items: list<array{service_id: int|null, description: string, quantity: string, unit_price: string, line_total: string, sort_order: int}>,
     *     subtotal: string,
     *     discount_amount: string,
     *     tax_rate: string,
     *     tax_amount: string,
     *     grand_total: string
     * }
     */
    public static function calculate(
        array $items,
        string|int|float $discountAmount = 0,
        string|int|float $taxRate = 0,
    ): array {
        $subtotalMinor = 0;
        $normalizedItems = [];

        foreach (array_values($items) as $index => $item) {
            $qty = (float) $item['quantity'];
            $unitMinor = self::toMinor($item['unit_price']);

            if ($qty <= 0 || $unitMinor < 0) {
                throw new InvalidArgumentException('Item quantity must be positive and unit price cannot be negative.');
            }

            $lineMinor = (int) round($qty * $unitMinor);
            $subtotalMinor += $lineMinor;

            $normalizedItems[] = [
                'service_id' => $item['service_id'] ?? null,
                'description' => $item['description'],
                'quantity' => number_format($qty, 2, '.', ''),
                'unit_price' => self::fromMinor($unitMinor),
                'line_total' => self::fromMinor($lineMinor),
                'sort_order' => $index + 1,
            ];
        }

        $discountMinor = self::toMinor($discountAmount);
        if ($discountMinor < 0 || $discountMinor > $subtotalMinor) {
            throw new InvalidArgumentException('Discount cannot be negative or exceed subtotal.');
        }

        $taxableMinor = $subtotalMinor - $discountMinor;
        $rate = max(0.0, (float) $taxRate);
        $taxMinor = (int) round($taxableMinor * ($rate / 100));
        $grandTotalMinor = $taxableMinor + $taxMinor;

        return [
            'items' => $normalizedItems,
            'subtotal' => self::fromMinor($subtotalMinor),
            'discount_amount' => self::fromMinor($discountMinor),
            'tax_rate' => number_format($rate, 2, '.', ''),
            'tax_amount' => self::fromMinor($taxMinor),
            'grand_total' => self::fromMinor($grandTotalMinor),
        ];
    }

    public static function toMinor(string|int|float $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function fromMinor(int $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }
}
