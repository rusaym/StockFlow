<?php

namespace Database\Seeders;

use App\Enums\LocationType;
use App\Models\Item;
use App\Models\Location;
use App\Models\StockBalance;
use App\Models\User;
use App\Services\StockLedger;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Six weeks of a small café chain, replayed through the real StockLedger so every
 * balance and average cost is produced by the same code the app uses:
 * weekly purchases at drifting prices, twice-weekly replenishment of the cafés,
 * daily sales, one stock count with shrinkage, and two items left running low.
 */
class DemoSeeder extends Seeder
{
    private const int DAYS = 42;

    /**
     * sku, name, unit, reorder level, base unit cost, daily use per café, decimals.
     *
     * @var list<array{0: string, 1: string, 2: string, 3: float, 4: float, 5: float, 6: int}>
     */
    private const array CATALOG = [
        ['BEAN-ESP', 'Espresso blend beans', 'kg', 25, 18.50, 1.6, 1],
        ['BEAN-DEC', 'Decaf beans', 'kg', 8, 21.00, 0.25, 2],
        ['MILK-OAT', 'Oat milk 1 L', 'L', 40, 2.10, 6, 0],
        ['MILK-WHL', 'Whole milk 1 L', 'L', 60, 1.35, 10, 0],
        ['CUP-12', 'Paper cup 12 oz', 'pcs', 1000, 0.085, 120, 0],
        ['LID-12', 'Lid for 12 oz cup', 'pcs', 1000, 0.042, 120, 0],
        ['SYR-VAN', 'Vanilla syrup 750 ml', 'pcs', 14, 7.80, 0.4, 0],
        ['CHOC-PWD', 'Chocolate powder', 'kg', 5, 12.40, 0.3, 2],
        ['NAPKIN', 'Napkins, pack of 500', 'pcs', 10, 4.90, 0.6, 0],
        ['FILTER-B', 'Batch brew filters, pack of 100', 'pcs', 4, 6.50, 0.5, 0],
    ];

    /**
     * Items that are deliberately under-ordered so the dashboard has something to flag.
     */
    private const array UNDER_ORDERED = ['BEAN-DEC', 'SYR-VAN'];

    private int $purchaseOrder = 1040;

    public function __construct(private StockLedger $ledger) {}

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        mt_srand(2026);

        $admin = User::factory()->admin()->create(['name' => 'Maya Chen', 'email' => 'admin@stockflow.test']);
        $staff = User::factory()->create(['name' => 'Leo Martins', 'email' => 'staff@stockflow.test']);

        $warehouse = Location::create(['name' => 'Central Warehouse', 'code' => 'WH', 'type' => LocationType::Warehouse]);
        $cafes = [
            Location::create(['name' => 'Downtown Café', 'code' => 'DT', 'type' => LocationType::Shop]),
            Location::create(['name' => 'Harbor Café', 'code' => 'HB', 'type' => LocationType::Shop]),
        ];

        $items = [];
        foreach (self::CATALOG as [$sku, $name, $unit, $reorder]) {
            $items[$sku] = Item::create(['sku' => $sku, 'name' => $name, 'unit' => $unit, 'reorder_level' => $reorder]);
        }

        // Captured before the clock is moved: inside the loop today() is the simulated day.
        $realToday = CarbonImmutable::today();
        $start = $realToday->subDays(self::DAYS);
        for ($day = 0; $day <= self::DAYS; $day++) {
            $date = $start->addDays($day);

            if ($date->isMonday() || $day === 0) {
                $this->at($date->setTime(8, 30));
                $this->purchase($items, $warehouse, $staff, $day === 0 ? 1.6 : 1.0);
            }

            if ($date->isTuesday() || $date->isFriday() || $day === 0) {
                $this->at($date->setTime(10, 15));
                foreach ($cafes as $cafe) {
                    $this->replenish($items, $warehouse, $cafe, $staff, $date->isTuesday() ? 3 : 4);
                }
            }

            if ($day === self::DAYS - 9) {
                $this->at($date->setTime(16, 40));
                $this->countWithShrinkage($items['MILK-OAT'], $cafes[0], $admin);
            }

            if ($date->eq($realToday)) {
                $this->at($date->setTime(7, 45));
                foreach (['MILK-OAT' => 2.05, 'MILK-WHL' => 1.38] as $sku => $cost) {
                    $this->ledger->receive($items[$sku], $warehouse, '96', (string) $cost, $staff, 'PO-'.$this->purchaseOrder++, 'Dairy delivery');
                }
                $this->at($date->setTime(9, 10));
                $this->ledger->transfer($items['CUP-12'], $warehouse, $cafes[1], '500', $staff, 'Weekend event');
            }

            if ($date->lt($realToday)) {
                $this->at($date->setTime(21, 5));
                foreach ($cafes as $cafe) {
                    $this->sellDay($items, $cafe, $staff, $date);
                }
            }
        }

        Carbon::setTestNow();
    }

    private function at(CarbonImmutable $moment): void
    {
        Carbon::setTestNow($moment);
    }

    /**
     * @param  array<string, Item>  $items
     */
    private function purchase(array $items, Location $warehouse, User $user, float $multiplier): void
    {
        foreach (self::CATALOG as [$sku, , , , $baseCost, $dailyUse, $decimals]) {
            $weekly = $dailyUse * 2 * 7 * 1.1 * $multiplier;
            if (in_array($sku, self::UNDER_ORDERED, true)) {
                $weekly *= 0.72;
            }
            $cost = $baseCost * (1 + mt_rand(-6, 9) / 100);

            $this->ledger->receive(
                $items[$sku], $warehouse, $this->decimal($weekly, $decimals), number_format($cost, 4, '.', ''), $user,
                'PO-'.$this->purchaseOrder++,
            );
        }
    }

    /**
     * @param  array<string, Item>  $items
     */
    private function replenish(array $items, Location $warehouse, Location $cafe, User $user, int $days): void
    {
        foreach (self::CATALOG as [$sku, , , , , $dailyUse, $decimals]) {
            $wanted = $dailyUse * $days * 1.05 - $this->onHand($items[$sku], $cafe);
            $quantity = $this->decimal(min($wanted, $this->onHand($items[$sku], $warehouse) * 0.5), $decimals);
            if ((float) $quantity > 0) {
                $this->ledger->transfer($items[$sku], $warehouse, $cafe, $quantity, $user, 'Replenishment');
            }
        }
    }

    /**
     * @param  array<string, Item>  $items
     */
    private function sellDay(array $items, Location $cafe, User $user, CarbonImmutable $date): void
    {
        $weekendFactor = $date->isWeekend() ? 1.25 : 1.0;
        foreach (self::CATALOG as [$sku, , , , , $dailyUse, $decimals]) {
            $expected = $dailyUse * $weekendFactor * mt_rand(80, 120) / 100;
            if ($decimals === 0) {
                // Whole units: sell the fractional part with matching probability, e.g. 0.4 a day ≈ 4 days in 10.
                $whole = floor($expected);
                $expected = $whole + (mt_rand(0, 99) / 100 < $expected - $whole ? 1 : 0);
            }
            $quantity = $this->decimal(min($expected, $this->onHand($items[$sku], $cafe)), $decimals);
            if ((float) $quantity > 0) {
                $this->ledger->issue($items[$sku], $cafe, $quantity, $user, 'SALES-'.$date->format('Ymd'));
            }
        }
    }

    private function countWithShrinkage(Item $item, Location $cafe, User $user): void
    {
        $counted = max(0, $this->onHand($item, $cafe) - 2);
        $this->ledger->count($item, $cafe, $this->decimal($counted, 0), $user, 'Monthly count: 2 cartons damaged');
    }

    private function onHand(Item $item, Location $location): float
    {
        return (float) (StockBalance::query()
            ->where('item_id', $item->id)
            ->where('location_id', $location->id)
            ->value('quantity') ?? 0);
    }

    /**
     * Rounds down so a quantity never exceeds what the caller capped it at.
     */
    private function decimal(float $value, int $decimals): string
    {
        $factor = 10 ** $decimals;

        return number_format(floor($value * $factor) / $factor, $decimals, '.', '');
    }
}
