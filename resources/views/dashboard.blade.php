<x-layouts.app title="Dashboard">
    @php($maxValue = max(1, $locations->max(fn ($location) => (float) $location->stock_value)))

    <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        <div class="card p-5">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Stock value</p>
            <p class="mt-1 text-2xl font-semibold">${{ number_format($totalValue, 2) }}</p>
            <p class="text-xs text-slate-400">at moving-average cost</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Items</p>
            <p class="mt-1 text-2xl font-semibold">{{ $itemCount }}</p>
            <p class="text-xs text-slate-400">across {{ $locations->count() }} locations</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Below reorder level</p>
            <p @class(['mt-1 text-2xl font-semibold', 'text-rose-600' => $lowStock->isNotEmpty()])>{{ $lowStock->count() }}</p>
            <p class="text-xs text-slate-400">total across locations</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Movements today</p>
            <p class="mt-1 text-2xl font-semibold">{{ $movementsToday }}</p>
            <p class="text-xs text-slate-400"><a href="{{ route('movements.index') }}" class="text-brand-600 hover:underline">Open the log</a></p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_1.4fr]">
        <section class="card p-5">
            <h2 class="font-semibold">Value by location</h2>
            <div class="mt-4 space-y-4">
                @foreach ($locations as $location)
                    <div>
                        <div class="flex items-baseline justify-between text-sm">
                            <span>{{ $location->name }} <span class="text-xs text-slate-400">{{ $location->type->label() }}</span></span>
                            <span class="font-medium">${{ number_format((float) $location->stock_value, 2) }}</span>
                        </div>
                        <div class="mt-1.5 h-2 rounded-full bg-slate-100">
                            <div class="h-2 rounded-full bg-brand-500" style="width: {{ round((float) $location->stock_value / $maxValue * 100, 1) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <h2 class="mt-8 font-semibold">Reorder soon</h2>
            @forelse ($lowStock as $item)
                <a href="{{ route('items.show', $item) }}" class="mt-3 flex items-center justify-between rounded-lg border border-rose-100 bg-rose-50/60 px-3 py-2 text-sm hover:border-rose-200">
                    <span><span class="font-mono text-xs text-slate-500">{{ $item->sku }}</span> {{ $item->name }}</span>
                    <span class="whitespace-nowrap text-rose-700">{{ $item->quantityLabel($item->total_quantity) }} <span class="text-slate-400">/ min {{ $item->quantityLabel($item->reorder_level) }}</span></span>
                </a>
            @empty
                <p class="mt-3 text-sm text-slate-500">Everything is above its reorder level.</p>
            @endforelse
        </section>

        <section class="card overflow-hidden">
            <div class="flex items-center justify-between p-5 pb-3">
                <h2 class="font-semibold">Recent movements</h2>
                <a href="{{ route('movements.index') }}" class="text-sm text-brand-600 hover:underline">All movements</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($recentMovements as $movement)
                            <tr>
                                <td class="td whitespace-nowrap text-slate-500">{{ $movement->occurred_at->diffForHumans(short: true) }}</td>
                                <td class="td"><x-type-badge :type="$movement->type" /></td>
                                <td class="td"><a href="{{ route('items.show', $movement->item) }}" class="hover:underline">{{ $movement->item->name }}</a><div class="text-xs text-slate-500">{{ $movement->location->name }}</div></td>
                                <td @class(['td text-right whitespace-nowrap font-medium', 'text-emerald-700' => (float) $movement->quantity > 0, 'text-rose-700' => (float) $movement->quantity < 0])>{{ $movement->item->quantityLabel($movement->quantity, signed: true) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.app>
