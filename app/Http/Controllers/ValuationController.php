<?php

namespace App\Http\Controllers;

use App\Services\StockValuation;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ValuationController extends Controller
{
    public function index(Request $request, StockValuation $valuation): View
    {
        $date = $this->date($request);

        return view('valuation.index', ['date' => $date, 'report' => $valuation->asOf($date->endOfDay())]);
    }

    public function export(Request $request, StockValuation $valuation): StreamedResponse
    {
        $date = $this->date($request);
        $report = $valuation->asOf($date->endOfDay());

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Location', 'SKU', 'Item', 'Quantity', 'Unit', 'Average cost', 'Value'], escape: '');
            foreach ($report['rows'] as $row) {
                fputcsv($out, [$row['location'], $row['sku'], $row['item'], $row['quantity'], $row['unit'], $row['average_cost'], $row['value']], escape: '');
            }
            fputcsv($out, ['Total', '', '', '', '', '', $report['total']], escape: '');
            fclose($out);
        }, 'stock-valuation-'.$date->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function date(Request $request): CarbonImmutable
    {
        $validated = $request->validate(['date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']]);

        return isset($validated['date']) ? CarbonImmutable::createFromFormat('Y-m-d', $validated['date']) : CarbonImmutable::today();
    }
}
