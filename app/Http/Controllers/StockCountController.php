<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockCountRequest;
use App\Models\Item;
use App\Models\Location;
use App\Services\StockLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;

class StockCountController extends Controller
{
    public function create(): View
    {
        return view('movements.count', [
            'items' => Item::query()->orderBy('name')->get(),
            'locations' => Location::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreStockCountRequest $request, StockLedger $ledger): RedirectResponse
    {
        $item = Item::findOrFail($request->integer('item_id'));
        $location = Location::findOrFail($request->integer('location_id'));

        try {
            $adjustment = $ledger->count($item, $location, (string) $request->validated('counted_quantity'), $request->user(), $request->input('note'));
        } catch (InvalidArgumentException $error) {
            return back()->withErrors(['counted_quantity' => $error->getMessage()])->withInput();
        }

        $status = $adjustment === null
            ? "Count matches the books at {$location->name}; nothing to adjust."
            : "Adjusted {$location->name} by {$item->quantityLabel($adjustment->quantity, signed: true)}.";

        return redirect()->route('items.show', $item)->with('status', $status);
    }
}
