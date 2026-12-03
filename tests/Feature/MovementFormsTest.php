<?php

namespace Tests\Feature;

use App\Enums\MovementType;
use App\Models\Item;
use App\Models\Location;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovementFormsTest extends TestCase
{
    use RefreshDatabase;

    private Location $warehouse;

    private Location $shop;

    private Item $item;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->warehouse = Location::factory()->warehouse()->create(['name' => 'Central Warehouse']);
        $this->shop = Location::factory()->create(['name' => 'Harbor Café']);
        $this->item = Item::factory()->create(['name' => 'Oat milk', 'unit' => 'L']);
        $this->staff = User::factory()->create();
    }

    private function quantityAt(Location $location): ?string
    {
        return StockBalance::query()->where('item_id', $this->item->id)->where('location_id', $location->id)->value('quantity');
    }

    public function test_the_forms_render_with_the_item_preselected(): void
    {
        foreach (['receipts.create', 'issues.create', 'transfers.create', 'counts.create'] as $route) {
            $this->actingAs($this->staff)->get(route($route, ['item_id' => $this->item->id]))
                ->assertOk()
                ->assertSee('<option value="'.$this->item->id.'" selected', false);
        }
    }

    public function test_receiving_stock_updates_the_balance_and_records_who_did_it(): void
    {
        $this->actingAs($this->staff)->post(route('receipts.store'), [
            'location_id' => $this->warehouse->id,
            'item_id' => $this->item->id,
            'quantity' => '48',
            'unit_cost' => '2.05',
            'reference' => 'PO-2001',
        ])->assertRedirect(route('items.show', $this->item))->assertSessionHas('status', 'Received 48 L at Central Warehouse.');

        $this->assertSame('48.000', $this->quantityAt($this->warehouse));
        $movement = StockMovement::sole();
        $this->assertSame(MovementType::Receipt, $movement->type);
        $this->assertTrue($movement->user->is($this->staff));
        $this->assertSame('PO-2001', $movement->reference);
    }

    public function test_receipts_are_validated(): void
    {
        $this->actingAs($this->staff)->from(route('receipts.create'))->post(route('receipts.store'), [
            'location_id' => 999,
            'item_id' => $this->item->id,
            'quantity' => '-2',
            'unit_cost' => '1.23456',
        ])->assertRedirect(route('receipts.create'))->assertSessionHasErrors(['location_id', 'quantity', 'unit_cost']);

        $this->assertSame(0, StockMovement::count());
    }

    public function test_issuing_more_than_is_on_hand_explains_why_and_records_nothing(): void
    {
        app(StockLedger::class)->receive($this->item, $this->shop, '3', '2.00', $this->staff);

        $this->actingAs($this->staff)->from(route('issues.create'))->post(route('issues.store'), [
            'location_id' => $this->shop->id,
            'item_id' => $this->item->id,
            'quantity' => '5',
        ])->assertRedirect(route('issues.create'))
            ->assertSessionHasErrors(['quantity' => 'Only 3 L of Oat milk at Harbor Café, cannot take out 5 L.']);

        $this->assertSame(1, StockMovement::count());
        $this->assertSame('3.000', $this->quantityAt($this->shop));
    }

    public function test_transfers_move_stock_between_two_different_locations(): void
    {
        app(StockLedger::class)->receive($this->item, $this->warehouse, '40', '2.00', $this->staff);

        $this->actingAs($this->staff)->from(route('transfers.create'))->post(route('transfers.store'), [
            'item_id' => $this->item->id,
            'from_location_id' => $this->warehouse->id,
            'to_location_id' => $this->warehouse->id,
            'quantity' => '5',
        ])->assertSessionHasErrors(['to_location_id' => 'Choose a destination different from the source.']);

        $this->actingAs($this->staff)->post(route('transfers.store'), [
            'item_id' => $this->item->id,
            'from_location_id' => $this->warehouse->id,
            'to_location_id' => $this->shop->id,
            'quantity' => '12.5',
        ])->assertSessionHas('status', 'Moved 12.5 L from Central Warehouse to Harbor Café.');

        $this->assertSame('27.500', $this->quantityAt($this->warehouse));
        $this->assertSame('12.500', $this->quantityAt($this->shop));
    }

    public function test_stock_counts_post_the_difference_or_nothing(): void
    {
        app(StockLedger::class)->receive($this->item, $this->shop, '20', '2.00', $this->staff);

        $this->actingAs($this->staff)->post(route('counts.store'), [
            'location_id' => $this->shop->id,
            'item_id' => $this->item->id,
            'counted_quantity' => '18',
            'note' => 'Two cartons damaged',
        ])->assertSessionHas('status', 'Adjusted Harbor Café by −2 L.');

        $this->actingAs($this->staff)->post(route('counts.store'), [
            'location_id' => $this->shop->id,
            'item_id' => $this->item->id,
            'counted_quantity' => '18',
        ])->assertSessionHas('status', 'Count matches the books at Harbor Café; nothing to adjust.');

        $this->assertSame(2, StockMovement::count());
        $this->assertSame('18.000', $this->quantityAt($this->shop));
    }
}
