<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIssueRequest;
use App\Models\Item;
use App\Models\Location;
use App\Services\InsufficientStock;
use App\Services\StockLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;

class IssueController extends Controller
{
    public function create(): View
    {
        return view('movements.issue', [
            'items' => Item::query()->orderBy('name')->get(),
            'locations' => Location::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreIssueRequest $request, StockLedger $ledger): RedirectResponse
    {
        $item = Item::findOrFail($request->integer('item_id'));
        $location = Location::findOrFail($request->integer('location_id'));

        try {
            $ledger->issue($item, $location, (string) $request->validated('quantity'), $request->user(), $request->input('reference'), $request->input('note'));
        } catch (InsufficientStock|InvalidArgumentException $error) {
            return back()->withErrors(['quantity' => $error->getMessage()])->withInput();
        }

        return redirect()->route('items.show', $item)
            ->with('status', "Issued {$item->quantityLabel((string) $request->validated('quantity'))} from {$location->name}.");
    }
}
