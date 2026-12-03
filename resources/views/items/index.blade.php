<x-layouts.app title="Items">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('items.index') }}" class="flex gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="SKU or name…" class="field w-64" aria-label="Search items">
            <button type="submit" class="btn-secondary">Search</button>
        </form>
        @can('manage-items')
            <a href="{{ route('items.create') }}" class="btn-primary">New item</a>
        @endcan
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-200 text-sm">
            <thead class="border-b border-slate-200">
                <tr>
                    <th class="th">Item</th>
                    @foreach ($locations as $location)
                        <th class="th text-right">{{ $location->code }}</th>
                    @endforeach
                    <th class="th text-right">Total</th>
                    <th class="th text-right">Avg cost</th>
                    <th class="th text-right">Value</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $item)
                    @php($balances = $item->balances->keyBy('location_id'))
                    @php($total = (float) $item->total_quantity)
                    <tr class="hover:bg-slate-50/70">
                        <td class="td">
                            <a href="{{ route('items.show', $item) }}" class="font-medium hover:underline">{{ $item->name }}</a>
                            <div class="font-mono text-xs text-slate-500">{{ $item->sku }}</div>
                        </td>
                        @foreach ($locations as $location)
                            <td class="td text-right whitespace-nowrap text-slate-600">
                                {{ isset($balances[$location->id]) && (float) $balances[$location->id]->quantity !== 0.0 ? $item->quantityLabel($balances[$location->id]->quantity) : '—' }}
                            </td>
                        @endforeach
                        <td class="td text-right whitespace-nowrap font-medium">
                            {{ $item->quantityLabel($total) }}
                            @if ($item->isBelowReorderLevel())
                                <div><span class="rounded-full bg-rose-50 px-1.5 py-0.5 text-xs font-normal text-rose-700 ring-1 ring-rose-200 ring-inset">low</span></div>
                            @endif
                        </td>
                        <td class="td text-right whitespace-nowrap">{{ $total > 0 ? '$'.number_format((float) $item->stock_value / $total, 2) : '—' }}</td>
                        <td class="td text-right whitespace-nowrap font-medium">${{ number_format((float) $item->stock_value, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $locations->count() + 4 }}" class="td py-10 text-center text-slate-500">No items match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
</x-layouts.app>
