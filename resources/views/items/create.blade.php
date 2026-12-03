<x-layouts.app title="New item">
    <form method="POST" action="{{ route('items.store') }}" class="card max-w-xl space-y-4 p-6">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field label="SKU" name="sku" hint="Letters, numbers, dashes.">
                <input name="sku" value="{{ old('sku') }}" required maxlength="32" class="field font-mono uppercase">
            </x-field>
            <x-field label="Unit" name="unit" hint="pcs, kg, L, box…">
                <input name="unit" value="{{ old('unit', 'pcs') }}" required maxlength="16" class="field">
            </x-field>
        </div>
        <x-field label="Name" name="name">
            <input name="name" value="{{ old('name') }}" required maxlength="120" class="field">
        </x-field>
        <x-field label="Reorder level" name="reorder_level" hint="Shown as “reorder soon” when total stock falls below it.">
            <input name="reorder_level" value="{{ old('reorder_level', '0') }}" required inputmode="decimal" class="field">
        </x-field>
        <div class="flex justify-end gap-2">
            <a href="{{ route('items.index') }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Create item</button>
        </div>
    </form>
</x-layouts.app>
