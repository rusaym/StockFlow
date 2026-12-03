<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use App\Services\StockLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryPagesTest extends TestCase
{
    use RefreshDatabase;

    private Location $warehouse;

    private Location $shop;

    private Item $item;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->warehouse = Location::factory()->warehouse()->create(['name' => 'Central Warehouse', 'code' => 'WH']);
        $this->shop = Location::factory()->create(['name' => 'Harbor Café', 'code' => 'HB']);
        $this->item = Item::factory()->create(['sku' => 'BEAN-ESP', 'name' => 'Espresso beans', 'unit' => 'kg', 'reorder_level' => '30']);
        $this->staff = User::factory()->create();

        $ledger = app(StockLedger::class);
        $ledger->receive($this->item, $this->warehouse, '20', '4.00', $this->staff, 'PO-1');
        $ledger->transfer($this->item, $this->warehouse, $this->shop, '5', $this->staff);
        $ledger->issue($this->item, $this->shop, '1', $this->staff, 'SALES-1');
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('items.index'))->assertRedirect(route('login'));
        $this->post(route('receipts.store'))->assertRedirect(route('login'));
    }

    public function test_users_sign_in_and_out(): void
    {
        $user = User::factory()->create(['email' => 'maya@example.test']);

        $this->post(route('login.store'), ['email' => 'maya@example.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_wrong_password_is_rejected_and_attempts_are_rate_limited(): void
    {
        User::factory()->create(['email' => 'maya@example.test']);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login.store'), ['email' => 'maya@example.test', 'password' => 'nope'])
                ->assertSessionHasErrors('email');
        }
        $this->post(route('login.store'), ['email' => 'maya@example.test', 'password' => 'password'])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_dashboard_shows_stock_value_and_items_to_reorder(): void
    {
        // Warehouse 15 kg + café 4 kg, all at 4.00.
        $this->actingAs($this->staff)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Stock value', '$76.00'])
            ->assertSeeInOrder(['Reorder soon', 'Espresso beans', '19 kg'])
            ->assertSee('Transfer in');
    }

    public function test_item_list_shows_stock_per_location_and_the_ledger_shows_history(): void
    {
        $this->actingAs($this->staff)->get(route('items.index'))
            ->assertOk()
            ->assertSeeInOrder(['WH', 'HB', 'Espresso beans', '15 kg', '4 kg', '19 kg', '$4.00', '$76.00']);

        $this->actingAs($this->staff)->get(route('items.show', $this->item))
            ->assertOk()
            ->assertSeeInOrder(['Issue', '−1 kg', 'Transfer in', '+5 kg', 'Transfer out', '−5 kg', 'Receipt', '+20 kg', 'PO-1']);
    }

    public function test_only_admins_can_add_items(): void
    {
        $this->actingAs($this->staff)->get(route('items.create'))->assertForbidden();
        $this->actingAs($this->staff)->post(route('items.store'), ['sku' => 'NEW-1', 'name' => 'New', 'unit' => 'pcs', 'reorder_level' => '1'])->assertForbidden();
        $this->actingAs($this->staff)->get(route('items.index'))->assertDontSee('New item');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('items.index'))->assertSee('New item');
        $this->actingAs($admin)->post(route('items.store'), ['sku' => 'CUP-12', 'name' => 'Paper cup 12 oz', 'unit' => 'pcs', 'reorder_level' => '500'])
            ->assertRedirect(route('items.show', Item::where('sku', 'CUP-12')->firstOrFail()))
            ->assertSessionHas('status', 'Item CUP-12 created.');

        $this->actingAs($admin)->from(route('items.create'))
            ->post(route('items.store'), ['sku' => 'CUP-12', 'name' => 'Duplicate', 'unit' => 'pcs', 'reorder_level' => '-1'])
            ->assertRedirect(route('items.create'))
            ->assertSessionHasErrors(['sku', 'reorder_level']);
    }

    public function test_movement_log_filters_by_type(): void
    {
        $this->actingAs($this->staff)->get(route('movements.index', ['type' => 'issue']))
            ->assertOk()
            ->assertSee('SALES-1')
            ->assertDontSee('PO-1');
    }

    public function test_movement_log_exports_the_filtered_rows_as_csv(): void
    {
        $response = $this->actingAs($this->staff)->get(route('movements.export', ['type' => 'receipt']));

        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=utf-8');
        $lines = array_map('str_getcsv', explode("\n", trim($response->streamedContent())), array_fill(0, 2, ','), array_fill(0, 2, '"'), array_fill(0, 2, ''));
        $this->assertCount(2, $lines);
        $this->assertSame(['Date', 'Location', 'SKU', 'Item', 'Type', 'Quantity', 'Unit', 'Unit cost', 'Value', 'Balance', 'Average cost', 'Reference', 'Note', 'User'], $lines[0]);
        $this->assertSame(['WH', 'BEAN-ESP', 'Espresso beans', 'Receipt', '20.000', 'kg', '4.0000', '80.00'], array_slice($lines[1], 1, 8));
    }

    public function test_valuation_report_and_csv(): void
    {
        $this->actingAs($this->staff)->get(route('valuation.index'))
            ->assertOk()
            ->assertSeeInOrder(['Total value', '$76.00', 'Central Warehouse', '$60.00', 'Harbor Café', '$16.00']);

        $csv = $this->actingAs($this->staff)->get(route('valuation.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('"Central Warehouse",BEAN-ESP,"Espresso beans",15.000,kg,4.0000,60.00', $csv);
        $this->assertStringEndsWith("Total,,,,,,76.00\n", $csv);

        $this->actingAs($this->staff)->from(route('valuation.index'))
            ->get(route('valuation.index', ['date' => now()->addDay()->format('Y-m-d')]))
            ->assertSessionHasErrors('date');
    }
}
