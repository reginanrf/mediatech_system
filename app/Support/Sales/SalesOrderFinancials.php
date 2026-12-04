<?php

namespace App\Support\Sales;

use App\Models\Sales\SalesOrder;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Model;

/**
 * Ringkasan "Nilai penjualan / Harga modal snapshot / Estimasi profit kotor" pada detail SO (prototype v11).
 *
 *  - Nilai penjualan = grand_total - PPN - biaya lain (nilai sebelum pajak).
 *  - Harga modal = jumlah (quantity_ordered x unit_cost_snapshot).
 *  - unit_cost_snapshot NULL berarti biaya BELUM diketahui, bukan nol (handover §13 poin 4):
 *    bila ada satu saja yang NULL, modal dan profit dilaporkan null ("belum tersedia").
 *  - Basis modal memakai quantity pesanan (estimasi) [TIDAK TERCANTUM DI REFERENSI — PERLU KONFIRMASI].
 */
final class SalesOrderFinancials
{
    /** @return array{revenue: string, cost: ?string, profit: ?string} */
    public static function summarize(SalesOrder $order): array
    {
        $revenue = BigDecimal::of(self::rawNumeric($order, 'grand_total'))
            ->minus(self::rawNumeric($order, 'tax_amount'))
            ->minus(self::rawNumeric($order, 'other_charges'));

        $cost = BigDecimal::zero();
        $complete = $order->items->isNotEmpty();

        foreach ($order->items as $item) {
            $unitCost = self::rawValue($item, 'unit_cost_snapshot');
            if ($unitCost === null || trim((string) $unitCost) === '') {
                $complete = false;
                break;
            }

            $qty = self::rawNumeric($item, 'quantity_ordered');
            $cost = $cost->plus(BigDecimal::of($qty)->multipliedBy(trim((string) $unitCost)));
        }

        return [
            'revenue' => (string) $revenue->toScale(2, RoundingMode::HALF_UP),
            'cost' => $complete ? (string) $cost->toScale(2, RoundingMode::HALF_UP) : null,
            'profit' => $complete ? (string) $revenue->minus($cost)->toScale(2, RoundingMode::HALF_UP) : null,
        ];
    }

    private static function rawValue(Model $model, string $key): mixed
    {
        $attributes = $model->getAttributes();

        return array_key_exists($key, $attributes)
            ? $attributes[$key]
            : $model->getRawOriginal($key);
    }

    private static function rawNumeric(Model $model, string $key): string
    {
        $value = self::rawValue($model, $key);

        if ($value === null || trim((string) $value) === '') {
            return '0';
        }

        return trim((string) $value);
    }
}
