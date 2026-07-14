<?php

// Shared subtotal/discount/tax/total math used by Sales, Quotations and Purchases.
class Pricing
{
    public static function compute(array $items, string $discountType, float $discountValue, float $taxPercentage): array
    {
        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += (float) $item['quantity'] * (float) $item['unit_price'];
        }

        $discountAmount = $discountType === 'percent' ? $subtotal * $discountValue / 100 : $discountValue;
        $discountAmount = max(0, min($discountAmount, $subtotal));

        $taxable = $subtotal - $discountAmount;
        $taxAmount = $taxable * $taxPercentage / 100;
        $total = $taxable + $taxAmount;

        return [
            'subtotal' => round($subtotal, 2),
            'discount_amount' => round($discountAmount, 2),
            'tax_amount' => round($taxAmount, 2),
            'total' => round($total, 2),
        ];
    }
}
