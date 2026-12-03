<?php

namespace Tests\Feature;

use App\Enums\MovementType;
use App\Models\Item;
use App\Models\Location;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\InsufficientStock;
use App\Services\StockLedger;
use App\Services\StockValuation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class StockLedgerTest extends TestCase
{
    use RefreshDatabase;

    private StockLedger $ledger;

    private Item $item;

    private Location $warehouse;

    private Location $shop;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ledger = app(StockLedger::class);
        $this->item = Item::factory()->create(['unit' => 'kg']);
        $this->warehouse = Location::factory()->warehouse()->create();
        $this->shop = Location::factory()->create();
        $this->user = User::factory()->create();
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function balance(Location $location): array
    {
        $balance = StockBalance::query()->where('item_id', $this->item->id)->where('location_id', $location->id)->firstOrFail();

        return [$balance->quantity, $balance->average_cost];
    }

    public function test_receipts_blend_into_a_moving_average_cost(): void
    {
        $this->ledger->receive($this->item, $this->warehouse, '10', '4.00', $this->user);
        $this->ledger->receive($this->item, $this->warehouse, '30', '5.00', $this->user);

        $this->assertSame(['40.000', '4.7500'], $this->balance($this->warehouse));
    }

    public function test_averages_are_exact_decimals_not_floats(): void
    {
        $this->ledger->receive($this->item, $this->warehouse, '3', '0.10', $this->user);
        $this->ledger->receive($this->item, $this->warehouse, '3', '0.20', $this->user);
        $this->ledger->receive($this->item, $this->warehouse, '1', '0.70', $this->user);

        // (0.30 + 0.60 + 0.70) / 7 = 0.228571… -> 0.2286
        $this->assertSame(['7.000', '0.2286'], $this->balance($this->warehouse));
    }

    public function test_issues_leave_at_the_current_average_and_keep_it(): void
    {
        $this->ledger->receive($this->item, $this->warehouse, '40', '4.75', $this->user);

        $issue = $this->ledger->issue($this->item, $this->warehouse, '15', $this->user, 'INV-1001');

        $this->assertSame('-15.000', $issue->quantity);
        $this->assertSame('4.7500', $issue->unit_cost);
        $this->assertSame(['25.000', '4.7500'], $this->balance($this->warehouse));
        $this->assertSame('25.000', $issue->balance_quantity);
    }

    public function test_stock_never_goes_negative(): void
    {
        $this->ledger->receive($this->item, $this->warehouse, '5', '2.00', $this->user);

        try {
            $this->ledger->issue($this->item, $this->warehouse, '5.001', $this->user);
            $this->fail('Expected InsufficientStock.');
        } catch (InsufficientStock $error) {
            $this->assertSame('5.000', $error->available);
            $this->assertStringContainsString('Only 5 kg of '.$this->item->name, $error->getMessage());
            $this->assertStringContainsString('cannot take out 5.001 kg', $error->getMessage());
        }

        $this->assertSame(['5.000', '2.0000'], $this->balance($this->warehouse));
        $this->assertSame(1, StockMovement::count());
    }

    public function test_transfers_carry_the_source_average_cost(): void
    {
        $this->ledger->receive($this->item, $this->warehouse, '40', '4.75', $this->user);
        $this->ledger->receive($this->item, $this->shop, '10', '5.20', $this->user);

        ['out' => $out, 'in' => $in] = $this->ledger->transfer($this->item, $this->warehouse, $this->shop, '20', $this->user);

        $this->assertSame(['20.000', '4.7500'], $this->balance($this->warehouse));
        // (10 × 5.20 + 20 × 4.75) / 30 = 4.90
        $this->assertSame(['30.000', '4.9000'], $this->balance($this->shop));
        $this->assertSame(MovementType::TransferOut, $out->type);
        $this->assertSame('4.7500', $in->unit_cost);
        $this->assertNotNull($out->transfer_id);
        $this->assertSame($out->transfer_id, $in->transfer_id);
    }

    public function test_a_failed_transfer_changes_nothing_on_either_side(): void
    {
        $this->ledger->receive($this->item, $this->warehouse, '5', '3.00', $this->user);

        $this->expectException(InsufficientStock::class);

        try {
            $this->ledger->transfer($this->item, $this->warehouse, $this->shop, '8', $this->user);
        } finally {
            $this->assertSame(['5.000', '3.0000'], $this->balance($this->warehouse));
            $this->assertFalse(StockBalance::query()->where('location_id', $this->shop->id)->exists());
            $this->assertSame(1, StockMovement::count());
        }
    }

    public function test_transfers_need_two_different_locations(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->ledger->transfer($this->item, $this->shop, $this->shop, '1', $this->user);
    }

    public function test_stock_counts_post_only_the_difference_at_the_average_cost(): void
    {
        $this->ledger->receive($this->item, $this->shop, '20', '2.50', $this->user);

        $shrinkage = $this->ledger->count($this->item, $this->shop, '18.5', $this->user, 'Weekly count');
        $this->assertSame('-1.500', $shrinkage->quantity);
        $this->assertSame('2.5000', $shrinkage->unit_cost);

        $this->assertNull($this->ledger->count($this->item, $this->shop, '18.500', $this->user));

        $found = $this->ledger->count($this->item, $this->shop, '19', $this->user);
        $this->assertSame('0.500', $found->quantity);
        $this->assertSame(['19.000', '2.5000'], $this->balance($this->shop));
    }

    public function test_bad_numbers_are_rejected_before_anything_is_written(): void
    {
        foreach ([['0', '1'], ['-3', '1'], ['abc', '1'], ['2', '-1']] as [$quantity, $cost]) {
            try {
                $this->ledger->receive($this->item, $this->warehouse, $quantity, $cost, $this->user);
                $this->fail("Accepted quantity {$quantity} at cost {$cost}.");
            } catch (InvalidArgumentException) {
                // expected
            }
        }

        $this->assertSame(0, StockMovement::count());
    }

    public function test_valuation_reads_the_balance_as_of_a_past_moment(): void
    {
        $this->travelTo(now()->subDays(3));
        $this->ledger->receive($this->item, $this->warehouse, '10', '4.00', $this->user);
        $threeDaysAgo = now();

        $this->travelBack();
        $this->ledger->receive($this->item, $this->warehouse, '10', '6.00', $this->user);

        $then = app(StockValuation::class)->asOf($threeDaysAgo);
        $this->assertSame('40.00', $then['total']);
        $this->assertSame('4.0000', $then['rows'][0]['average_cost']);

        $now = app(StockValuation::class)->asOf(now());
        $this->assertSame('100.00', $now['total']);
        $this->assertSame([$this->warehouse->name => '100.00'], $now['by_location']);
    }
}
