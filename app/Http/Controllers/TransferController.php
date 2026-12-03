<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransferRequest;
use App\Models\Item;
use App\Models\Location;
use App\Services\InsufficientStock;
use App\Services\StockLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;

class TransferController extends Controller
{
    public function create(): View
    {
        return view('movements.transfer', [
            'items' => Item::query()->orderBy('name')->get(),
            'locations' => Location::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreTransferRequest $request, StockLedger $ledger): RedirectResponse
    {
        $item = Item::findOrFail($request->integer('item_id'));
        $from = Location::findOrFail($request->integer('from_location_id'));
        $to = Location::findOrFail($request->integer('to_location_id'));

        try {
            $ledger->transfer($item, $from, $to, (string) $request->validated('quantity'), $request->user(), $request->input('note'));
        } catch (InsufficientStock|InvalidArgumentException $error) {
            return back()->withErrors(['quantity' => $error->getMessage()])->withInput();
        }

        return redirect()->route('items.show', $item)
            ->with('status', "Moved {$item->quantityLabel((string) $request->validated('quantity'))} from {$from->name} to {$to->name}.");
    }
}
