<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReceiptRequest;
use App\Models\Item;
use App\Models\Location;
use App\Services\StockLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;

class ReceiptController extends Controller
{
    public function create(): View
    {
        return view('movements.receipt', [
            'items' => Item::query()->orderBy('name')->get(),
            'locations' => Location::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreReceiptRequest $request, StockLedger $ledger): RedirectResponse
    {
        $item = Item::findOrFail($request->integer('item_id'));
        $location = Location::findOrFail($request->integer('location_id'));

        try {
            $ledger->receive($item, $location, (string) $request->validated('quantity'), (string) $request->validated('unit_cost'), $request->user(), $request->input('reference'), $request->input('note'));
        } catch (InvalidArgumentException $error) {
            return back()->withErrors(['quantity' => $error->getMessage()])->withInput();
        }

        return redirect()->route('items.show', $item)
            ->with('status', "Received {$item->quantityLabel((string) $request->validated('quantity'))} at {$location->name}.");
    }
}
