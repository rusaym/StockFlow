@props(['title' => null])

@php
    $nav = [
        'Inventory' => [
            ['dashboard', 'Dashboard', 'dashboard'],
            ['items.index', 'Items', 'items.*'],
        ],
        'Record' => [
            ['receipts.create', 'Receive stock', 'receipts.*'],
            ['issues.create', 'Issue / sale', 'issues.*'],
            ['transfers.create', 'Transfer', 'transfers.*'],
            ['counts.create', 'Stock count', 'counts.*'],
        ],
        'Reports' => [
            ['movements.index', 'Movement log', 'movements.*'],
            ['valuation.index', 'Valuation', 'valuation.*'],
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full text-slate-900 antialiased">
<div class="flex min-h-full">
    <aside class="hidden w-60 shrink-0 flex-col border-r border-slate-200 bg-white lg:flex">
        <a href="{{ route('dashboard') }}" class="flex h-16 items-center gap-2 px-5 font-semibold tracking-tight">
            <span class="grid size-8 place-items-center rounded-lg bg-brand-600 text-white">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4" aria-hidden="true"><path d="M3 9l9-5 9 5v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M9 21V12h6v9"/></svg>
            </span>
            {{ config('app.name') }}
        </a>
        <nav class="flex-1 space-y-6 px-3 py-4 text-sm">
            @foreach ($nav as $section => $links)
                <div>
                    <p class="px-2 pb-1 text-xs font-medium tracking-wide text-slate-400 uppercase">{{ $section }}</p>
                    @foreach ($links as [$route, $label, $pattern])
                        <a href="{{ route($route) }}" @class([
                            'block rounded-lg px-2 py-1.5',
                            'bg-brand-50 font-medium text-brand-700' => request()->routeIs($pattern),
                            'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs($pattern),
                        ])>{{ $label }}</a>
                    @endforeach
                </div>
            @endforeach
        </nav>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 lg:px-8">
            <h1 class="truncate text-lg font-semibold">{{ $title }}</h1>
            <div class="flex items-center gap-3 text-sm">
                <span class="hidden text-slate-600 sm:inline">{{ auth()->user()->name }}</span>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ auth()->user()->role->label() }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-slate-500 hover:text-slate-900">Sign out</button>
                </form>
            </div>
        </header>

        <nav class="flex gap-1 overflow-x-auto border-b border-slate-200 bg-white px-2 py-2 text-sm lg:hidden">
            @foreach (collect($nav)->flatten(1) as [$route, $label, $pattern])
                <a href="{{ route($route) }}" @class([
                    'shrink-0 rounded-lg px-3 py-1.5',
                    'bg-brand-50 font-medium text-brand-700' => request()->routeIs($pattern),
                    'text-slate-600' => ! request()->routeIs($pattern),
                ])>{{ $label }}</a>
            @endforeach
        </nav>

        <main class="flex-1 p-4 lg:p-8">
            @if (session('status'))
                <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
