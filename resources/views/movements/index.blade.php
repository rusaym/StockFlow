<x-layouts.app title="Movement log">
    <form method="GET" action="{{ route('movements.index') }}" class="card mb-4 grid gap-3 p-4 sm:grid-cols-3 xl:grid-cols-6">
        <select name="location_id" class="field" aria-label="Location"><x-select-options :options="$locations" :selected="$filters['location_id']" placeholder="All locations" /></select>
        <select name="item_id" class="field" aria-label="Item"><x-select-options :options="$items" :selected="$filters['item_id']" placeholder="All items" /></select>
        <select name="type" class="field" aria-label="Type">
            <option value="">All types</option>
            @foreach ($types as $type)
                <option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ $filters['from'] }}" class="field" aria-label="From date">
        <input type="date" name="to" value="{{ $filters['to'] }}" class="field" aria-label="To date">
        <div class="flex gap-2">
            <button type="submit" class="btn-primary flex-1">Filter</button>
            <a href="{{ route('movements.export', array_filter($filters)) }}" class="btn-secondary" title="Download the filtered log as CSV">CSV</a>
        </div>
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-250 text-sm">
            <thead class="border-b border-slate-200">
                <tr>
                    <th class="th">Date</th>
                    <th class="th">Item</th>
                    <th class="th">Location</th>
                    <th class="th">Type</th>
                    <th class="th text-right">Quantity</th>
                    <th class="th text-right">Unit cost</th>
                    <th class="th text-right">Value</th>
                    <th class="th">Reference</th>
                    <th class="th">By</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($movements as $movement)
                    <tr>
                        <td class="td whitespace-nowrap text-slate-600">{{ $movement->occurred_at->format('M j, H:i') }}</td>
                        <td class="td"><a href="{{ route('items.show', $movement->item) }}" class="hover:underline">{{ $movement->item->name }}</a><div class="font-mono text-xs text-slate-500">{{ $movement->item->sku }}</div></td>
                        <td class="td whitespace-nowrap">{{ $movement->location->name }}</td>
                        <td class="td"><x-type-badge :type="$movement->type" /></td>
                        <td @class(['td text-right whitespace-nowrap font-medium', 'text-emerald-700' => (float) $movement->quantity > 0, 'text-rose-700' => (float) $movement->quantity < 0])>{{ $movement->item->quantityLabel($movement->quantity, signed: true) }}</td>
                        <td class="td text-right whitespace-nowrap">${{ number_format((float) $movement->unit_cost, 4) }}</td>
                        <td class="td text-right whitespace-nowrap">{{ $movement->value() < 0 ? '−' : '' }}${{ number_format(abs($movement->value()), 2) }}</td>
                        <td class="td text-slate-600">{{ $movement->reference ?? '—' }}</td>
                        <td class="td whitespace-nowrap text-slate-600">{{ $movement->user?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="td py-10 text-center text-slate-500">No movements match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $movements->links() }}</div>
</x-layouts.app>
