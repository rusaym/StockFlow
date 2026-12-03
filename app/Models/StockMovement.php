<?php

namespace App\Models;

use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'item_id', 'location_id', 'user_id', 'type', 'quantity', 'unit_cost',
    'balance_quantity', 'balance_average_cost', 'reference', 'note', 'transfer_id', 'occurred_at',
])]
class StockMovement extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:4',
            'balance_quantity' => 'decimal:3',
            'balance_average_cost' => 'decimal:4',
            'occurred_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Value of this movement at its unit cost (negative for outflows).
     */
    public function value(): float
    {
        return (float) $this->quantity * (float) $this->unit_cost;
    }

    /**
     * Applies the movement-log filters from the query string.
     *
     * @param  Builder<StockMovement>  $query
     * @param  array{location_id?: int|string|null, item_id?: int|string|null, type?: string|null, from?: string|null, to?: string|null}  $filters
     * @return Builder<StockMovement>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['location_id'] ?? null, fn (Builder $q, $id) => $q->where('location_id', $id))
            ->when($filters['item_id'] ?? null, fn (Builder $q, $id) => $q->where('item_id', $id))
            ->when(MovementType::tryFrom($filters['type'] ?? ''), fn (Builder $q, MovementType $type) => $q->where('type', $type))
            ->when($filters['from'] ?? null, fn (Builder $q, $from) => $q->where('occurred_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'] ?? null, fn (Builder $q, $to) => $q->where('occurred_at', '<=', $to.' 23:59:59'));
    }
}
