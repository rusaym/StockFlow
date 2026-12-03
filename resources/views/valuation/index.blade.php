<x-layouts.app title="Stock valuation">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" action="{{ route('valuation.index') }}" class="flex items-end gap-2">
            <x-field label="As of end of day" name="date">
                <input type="date" name="date" value="{{ $date->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" class="field">
            </x-field>
            <button type="submit" class="btn-secondary">Show</button>
        </form>
        <a href="{{ route('valuation.export', ['date' => $date->format('Y-m-d')]) }}" class="btn-secondary">Download CSV</a>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card p-5">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Total value</p>
            <p class="mt-1 text-2xl font-semibold">${{ number_format((float) $report['total'], 2) }}</p>
            <p class="text-xs text-slate-400">{{ $date->format('M j, Y') }}</p>
        </div>
        @foreach ($report['by_location'] as $location => $value)
            <div class="card p-5">
                <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">{{ $location }}</p>
                <p class="mt-1 text-2xl font-semibold">${{ number_format((float) $value, 2) }}</p>
            </div>
        @endforeach
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-175 text-sm">
            <thead class="border-b border-slate-200">
                <tr>
                    <th class="th">Location</th>
                    <th class="th">Item</th>
                    <th class="th text-right">Quantity</th>
                    <th class="th text-right">Average cost</th>
                    <th class="th text-right">Value</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="td whitespace-nowrap">{{ $row['location'] }}</td>
                        <td class="td">{{ $row['item'] }} <span class="font-mono text-xs text-slate-500">{{ $row['sku'] }}</span></td>
                        <td class="td text-right whitespace-nowrap">{{ rtrim(rtrim(number_format((float) $row['quantity'], 3), '0'), '.') }} {{ $row['unit'] }}</td>
                        <td class="td text-right whitespace-nowrap">${{ number_format((float) $row['average_cost'], 4) }}</td>
                        <td class="td text-right whitespace-nowrap font-medium">${{ number_format((float) $row['value'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="td py-10 text-center text-slate-500">No stock on hand at that date.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
