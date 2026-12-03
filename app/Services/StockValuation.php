<?php

namespace App\Services;

use App\Models\StockMovement;
use BcMath\Number;
use Carbon\CarbonInterface;

/**
 * Stock on hand and its value at moving-average cost, as of any moment.
 *
 * Reads the balance stored on the latest ledger row per item and location up to that moment;
 * ids grow in posting order (StockLedger always posts "now"), so MAX(id) is the latest row.
 */
class StockValuation
{
    /**
     * @return array{
     *     rows: list<array{location: string, location_code: string, sku: string, item: string, unit: string, quantity: string, average_cost: string, value: string}>,
     *     by_location: array<string, string>,
     *     total: string
     * }
     */
    public function asOf(CarbonInterface $moment): array
    {
        $latestIds = StockMovement::query()
            ->selectRaw('MAX(id)')
            ->where('occurred_at', '<=', $moment)
            ->groupBy('item_id', 'location_id');

        $movements = StockMovement::query()
            ->with(['item', 'location'])
            ->whereIn('id', $latestIds)
            ->get()
            ->filter(fn (StockMovement $movement): bool => (float) $movement->balance_quantity !== 0.0)
            ->sortBy([
                fn (StockMovement $a, StockMovement $b): int => $a->location->name <=> $b->location->name,
                fn (StockMovement $a, StockMovement $b): int => $a->item->sku <=> $b->item->sku,
            ]);

        $rows = [];
        $byLocation = [];
        $total = new Number('0');

        foreach ($movements as $movement) {
            $value = (new Number($movement->balance_quantity) * new Number($movement->balance_average_cost))->round(2);
            $locationName = $movement->location->name;
            $byLocation[$locationName] = (string) (new Number($byLocation[$locationName] ?? '0') + $value)->round(2);
            $total += $value;

            $rows[] = [
                'location' => $locationName,
                'location_code' => $movement->location->code,
                'sku' => $movement->item->sku,
                'item' => $movement->item->name,
                'unit' => $movement->item->unit,
                'quantity' => $movement->balance_quantity,
                'average_cost' => $movement->balance_average_cost,
                'value' => (string) $value,
            ];
        }

        return ['rows' => $rows, 'by_location' => $byLocation, 'total' => (string) $total->round(2)];
    }
}
