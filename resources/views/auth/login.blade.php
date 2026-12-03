<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex h-full items-center justify-center p-4 text-slate-900 antialiased">
<div class="w-full max-w-sm">
    <div class="mb-6 flex items-center justify-center gap-2 text-lg font-semibold">
        <span class="grid size-9 place-items-center rounded-lg bg-brand-600 text-white">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-5" aria-hidden="true"><path d="M3 9l9-5 9 5v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M9 21V12h6v9"/></svg>
        </span>
        {{ config('app.name') }}
    </div>
    <form method="POST" action="{{ route('login.store') }}" class="card space-y-4 p-6">
        @csrf
        <div>
            <h1 class="text-lg font-semibold">Sign in</h1>
            <p class="text-sm text-slate-500">Inventory across your warehouse and shops.</p>
        </div>
        <x-field label="Email" name="email">
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field">
        </x-field>
        <x-field label="Password" name="password">
            <input type="password" name="password" required autocomplete="current-password" class="field">
        </x-field>
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="size-4 accent-brand-600"> Remember me
        </label>
        <button type="submit" class="btn-primary w-full">Sign in</button>
    </form>
    @if ($demo)
        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
            <p class="font-medium">Demo accounts (password: <span class="font-mono">password</span>)</p>
            <p class="mt-1"><span class="font-mono">admin@stockflow.test</span> — manages the catalog</p>
            <p><span class="font-mono">staff@stockflow.test</span> — records stock movements</p>
        </div>
    @endif
</div>
</body>
</html>
