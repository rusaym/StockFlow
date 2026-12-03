<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Location;
use App\Models\StockBalance;
use App\Models\StockMovement;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $locations = Location::query()
            ->addSelect([
                'stock_value' => StockBalance::query()
                    ->selectRaw('COALESCE(SUM(quantity * average_cost), 0)')
                    ->whereColumn('location_id', 'locations.id'),
            ])
            ->orderBy('name')
            ->get();

        $items = Item::query()->select('items.*')->withStockTotals()->orderBy('name')->get();

        return view('dashboard', [
            'locations' => $locations,
            'totalValue' => $locations->sum(fn (Location $location): float => (float) $location->stock_value),
            'itemCount' => $items->count(),
            'lowStock' => $items->filter(fn (Item $item): bool => $item->isBelowReorderLevel())->values(),
            'movementsToday' => StockMovement::query()->where('occurred_at', '>=', today())->count(),
            'recentMovements' => StockMovement::query()->with(['item', 'location', 'user'])->latest('id')->limit(8)->get(),
        ]);
    }
}
