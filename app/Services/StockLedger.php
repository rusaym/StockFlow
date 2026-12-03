<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Models\Item;
use App\Models\Location;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\User;
use BcMath\Number;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use ValueError;

/**
 * Posts stock movements and keeps balances at moving-average cost (AVCO).
 *
 * - Inflows at a known cost (receipts, transfers in) blend into the average:
 *   new average = (on hand × average + incoming × incoming cost) / (on hand + incoming).
 * - Outflows (issues, transfers out, negative counts) leave at the current average and do not change it.
 * - A transfer carries the source location's average cost to the destination.
 * - Stock never goes negative: the whole operation is rolled back instead.
 *
 * Every movement is written with the balance after it, in posting order, so the ledger can be
 * read as of any past moment (see StockValuation). All arithmetic is decimal (BCMath), not float.
 */
class StockLedger
{
    private const int QUANTITY_SCALE = 3;

    private const int COST_SCALE = 4;

    public function receive(Item $item, Location $location, string $quantity, string $unitCost, ?User $user, ?string $reference = null, ?string $note = null): StockMovement
    {
        $incoming = $this->positive($quantity, 'quantity');
        $cost = $this->nonNegative($unitCost, 'unit cost');

        return DB::transaction(fn (): StockMovement => $this->post($item, $location, MovementType::Receipt, $incoming, $cost, $user, $reference, $note));
    }

    public function issue(Item $item, Location $location, string $quantity, ?User $user, ?string $reference = null, ?string $note = null): StockMovement
    {
        $outgoing = $this->positive($quantity, 'quantity');

        return DB::transaction(fn (): StockMovement => $this->post($item, $location, MovementType::Issue, $this->negate($outgoing), null, $user, $reference, $note));
    }

    /**
     * Moves stock between locations at the source's average cost, atomically.
     *
     * @return array{out: StockMovement, in: StockMovement}
     */
    public function transfer(Item $item, Location $from, Location $to, string $quantity, ?User $user, ?string $note = null): array
    {
        if ($from->is($to)) {
            throw new InvalidArgumentException('The source and destination must be different locations.');
        }
        $moving = $this->positive($quantity, 'quantity');
        $transferId = (string) Str::uuid();

        return DB::transaction(function () use ($item, $from, $to, $moving, $user, $note, $transferId): array {
            $out = $this->post($item, $from, MovementType::TransferOut, $this->negate($moving), null, $user, null, $note, $transferId);
            $in = $this->post($item, $to, MovementType::TransferIn, $moving, new Number($out->unit_cost), $user, null, $note, $transferId);

            return ['out' => $out, 'in' => $in];
        });
    }

    /**
     * Records a physical count. Posts the difference as an adjustment at the current average cost,
     * or nothing when the count matches the books.
     */
    public function count(Item $item, Location $location, string $countedQuantity, ?User $user, ?string $note = null): ?StockMovement
    {
        $counted = $this->nonNegative($countedQuantity, 'counted quantity');

        return DB::transaction(function () use ($item, $location, $counted, $user, $note): ?StockMovement {
            $difference = $counted - new Number($this->lockedBalance($item, $location)->quantity);
            if ($difference == new Number('0')) {
                return null;
            }

            return $this->post($item, $location, MovementType::Adjustment, $difference, null, $user, null, $note);
        });
    }

    /**
     * Applies one signed change to a balance and appends it to the ledger. Call inside a transaction.
     */
    private function post(Item $item, Location $location, MovementType $type, Number $change, ?Number $unitCost, ?User $user, ?string $reference, ?string $note, ?string $transferId = null): StockMovement
    {
        $balance = $this->lockedBalance($item, $location);
        $onHand = new Number($balance->quantity);
        $average = new Number($balance->average_cost);
        $zero = new Number('0');
        $newQuantity = $onHand + $change;

        if ($change < $zero) {
            if ($newQuantity < $zero) {
                throw new InsufficientStock($item, $location, (string) $onHand, (string) $this->negate($change));
            }
            $cost = $average;
            $newAverage = $average;
        } else {
            $cost = $unitCost ?? $average;
            $newAverage = ($onHand * $average + $change * $cost)->div($newQuantity, 8)->round(self::COST_SCALE);
        }

        $balance->fill([
            'quantity' => (string) $newQuantity->round(self::QUANTITY_SCALE),
            'average_cost' => (string) $newAverage->round(self::COST_SCALE),
        ])->save();

        return StockMovement::create([
            'item_id' => $item->id,
            'location_id' => $location->id,
            'user_id' => $user?->id,
            'type' => $type,
            'quantity' => (string) $change->round(self::QUANTITY_SCALE),
            'unit_cost' => (string) $cost->round(self::COST_SCALE),
            'balance_quantity' => $balance->quantity,
            'balance_average_cost' => $balance->average_cost,
            'reference' => $reference,
            'note' => $note,
            'transfer_id' => $transferId,
            'occurred_at' => now(),
        ]);
    }

    private function lockedBalance(Item $item, Location $location): StockBalance
    {
        return StockBalance::query()
            ->where('item_id', $item->id)
            ->where('location_id', $location->id)
            ->lockForUpdate()
            ->first()
            ?? new StockBalance(['item_id' => $item->id, 'location_id' => $location->id, 'quantity' => '0', 'average_cost' => '0']);
    }

    private function negate(Number $value): Number
    {
        return new Number('0') - $value;
    }

    private function positive(string $value, string $field): Number
    {
        $number = $this->toNumber($value, $field);
        if ($number <= new Number('0')) {
            throw new InvalidArgumentException("The {$field} must be greater than zero.");
        }

        return $number;
    }

    private function nonNegative(string $value, string $field): Number
    {
        $number = $this->toNumber($value, $field);
        if ($number < new Number('0')) {
            throw new InvalidArgumentException("The {$field} cannot be negative.");
        }

        return $number;
    }

    private function toNumber(string $value, string $field): Number
    {
        try {
            return new Number(trim($value));
        } catch (ValueError $error) {
            throw new InvalidArgumentException("The {$field} must be a number.", previous: $error);
        }
    }
}
