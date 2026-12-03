<x-layouts.app :title="$item->name">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="font-mono text-sm text-slate-500">{{ $item->sku }}</p>
            <p class="text-sm text-slate-600">Unit: {{ $item->unit }} · Reorder level: {{ $item->quantityLabel($item->reorder_level) }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('receipts.create', ['item_id' => $item->id]) }}" class="btn-primary">Receive</a>
            <a href="{{ route('issues.create', ['item_id' => $item->id]) }}" class="btn-secondary">Issue</a>
            <a href="{{ route('transfers.create', ['item_id' => $item->id]) }}" class="btn-secondary">Transfer</a>
            <a href="{{ route('counts.create', ['item_id' => $item->id]) }}" class="btn-secondary">Count</a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($item->balances->sortBy('location.name') as $balance)
            <div class="card p-5">
                <p class="text-sm text-slate-500">{{ $balance->location->name }}</p>
                <p class="mt-1 text-2xl font-semibold">{{ $item->quantityLabel($balance->quantity) }}</p>
                <p class="text-sm text-slate-600">
                    avg ${{ number_format((float) $balance->average_cost, 4) }}
                    · value ${{ number_format((float) $balance->quantity * (float) $balance->average_cost, 2) }}
                </p>
            </div>
        @empty
            <p class="text-sm text-slate-500">No stock recorded yet.</p>
        @endforelse
    </div>

    <h2 class="mt-8 mb-3 font-semibold">Ledger</h2>
    <div class="card overflow-x-auto">
        <table class="w-full min-w-225 text-sm">
            <thead class="border-b border-slate-200">
                <tr>
                    <th class="th">Date</th>
                    <th class="th">Location</th>
                    <th class="th">Type</th>
                    <th class="th text-right">Quantity</th>
                    <th class="th text-right">Unit cost</th>
                    <th class="th text-right">Balance</th>
                    <th class="th text-right">Avg cost after</th>
                    <th class="th">Reference</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($movements as $movement)
                    <tr>
                        <td class="td whitespace-nowrap text-slate-600">{{ $movement->occurred_at->format('M j, H:i') }}</td>
                        <td class="td whitespace-nowrap">{{ $movement->location->name }}</td>
                        <td class="td"><x-type-badge :type="$movement->type" /></td>
                        <td @class(['td text-right whitespace-nowrap font-medium', 'text-emerald-700' => (float) $movement->quantity > 0, 'text-rose-700' => (float) $movement->quantity < 0])>{{ $item->quantityLabel($movement->quantity, signed: true) }}</td>
                        <td class="td text-right whitespace-nowrap">${{ number_format((float) $movement->unit_cost, 4) }}</td>
                        <td class="td text-right whitespace-nowrap">{{ $item->quantityLabel($movement->balance_quantity) }}</td>
                        <td class="td text-right whitespace-nowrap">${{ number_format((float) $movement->balance_average_cost, 4) }}</td>
                        <td class="td text-slate-600">{{ $movement->reference }}@if ($movement->note)<div class="text-xs text-slate-400">{{ $movement->note }}</div>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="td py-10 text-center text-slate-500">No movements yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $movements->links() }}</div>
</x-layouts.app>
