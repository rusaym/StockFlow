<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreItemRequest;
use App\Models\Item;
use App\Models\Location;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $items = Item::query()
            ->select('items.*')
            ->withStockTotals()
            ->with('balances')
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $q) => $q->where('sku', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"),
            ))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('items.index', [
            'items' => $items,
            'locations' => Location::query()->orderBy('name')->get(),
            'search' => $search,
        ]);
    }

    public function show(Item $item): View
    {
        $item->load(['balances' => fn ($query) => $query->with('location')]);

        return view('items.show', [
            'item' => $item,
            'movements' => $item->movements()->with(['location', 'user'])->latest('id')->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('items.create');
    }

    public function store(StoreItemRequest $request): RedirectResponse
    {
        $item = Item::create($request->validated());

        return redirect()->route('items.show', $item)->with('status', "Item {$item->sku} created.");
    }
}
