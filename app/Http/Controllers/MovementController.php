<?php

namespace App\Http\Controllers;

use App\Enums\MovementType;
use App\Models\Item;
use App\Models\Location;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MovementController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        return view('movements.index', [
            'movements' => StockMovement::query()
                ->with(['item', 'location', 'user'])
                ->filter($filters)
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'filters' => $filters,
            'locations' => Location::query()->orderBy('name')->get(),
            'items' => Item::query()->orderBy('name')->get(),
            'types' => MovementType::cases(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);

        return response()->streamDownload(function () use ($filters): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Location', 'SKU', 'Item', 'Type', 'Quantity', 'Unit', 'Unit cost', 'Value', 'Balance', 'Average cost', 'Reference', 'Note', 'User'], escape: '');

            StockMovement::query()
                ->with(['item', 'location', 'user'])
                ->filter($filters)
                ->orderBy('id')
                ->lazy()
                ->each(function (StockMovement $movement) use ($out): void {
                    fputcsv($out, [
                        $movement->occurred_at->toDateTimeString(),
                        $movement->location->code,
                        $movement->item->sku,
                        $movement->item->name,
                        $movement->type->label(),
                        $movement->quantity,
                        $movement->item->unit,
                        $movement->unit_cost,
                        number_format($movement->value(), 2, '.', ''),
                        $movement->balance_quantity,
                        $movement->balance_average_cost,
                        $movement->reference,
                        $movement->note,
                        $movement->user?->name,
                    ], escape: '');
                });

            fclose($out);
        }, 'stock-movements-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array{location_id: ?string, item_id: ?string, type: ?string, from: ?string, to: ?string}
     */
    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'location_id' => ['nullable', 'integer'],
            'item_id' => ['nullable', 'integer'],
            'type' => ['nullable', 'string'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return [
            'location_id' => $validated['location_id'] ?? null,
            'item_id' => $validated['item_id'] ?? null,
            'type' => $validated['type'] ?? null,
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
        ];
    }
}
