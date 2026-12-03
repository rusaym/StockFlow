<?php

namespace App\Models;

use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['sku', 'name', 'unit', 'reorder_level'])]
class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reorder_level' => 'decimal:3',
        ];
    }

    /**
     * @return HasMany<StockBalance, $this>
     */
    public function balances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Adds total_quantity and stock_value across all locations.
     *
     * @param  Builder<Item>  $query
     * @return Builder<Item>
     */
    public function scopeWithStockTotals(Builder $query): Builder
    {
        return $query->addSelect([
            'total_quantity' => StockBalance::query()
                ->selectRaw('COALESCE(SUM(quantity), 0)')
                ->whereColumn('item_id', 'items.id'),
            'stock_value' => StockBalance::query()
                ->selectRaw('COALESCE(SUM(quantity * average_cost), 0)')
                ->whereColumn('item_id', 'items.id'),
        ]);
    }

    /**
     * "12.5 kg", "40 pcs": pieces are whole numbers, other units keep up to 3 decimals.
     */
    public function quantityLabel(string|float|null $quantity, bool $signed = false): string
    {
        $value = (float) $quantity;
        $decimals = $this->unit === 'pcs' ? 0 : 3;
        $formatted = number_format(abs($value), $decimals);
        if ($decimals > 0) {
            $formatted = rtrim(rtrim($formatted, '0'), '.');
        }
        $sign = $signed ? ($value < 0 ? '−' : '+') : ($value < 0 ? '−' : '');

        return "{$sign}{$formatted} {$this->unit}";
    }

    public function isBelowReorderLevel(): bool
    {
        return (float) ($this->total_quantity ?? 0) < (float) $this->reorder_level;
    }
}
