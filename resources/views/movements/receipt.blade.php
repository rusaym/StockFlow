<x-layouts.app title="Receive stock">
    <form method="POST" action="{{ route('receipts.store') }}" class="card max-w-xl space-y-4 p-6">
        @csrf
        <p class="text-sm text-slate-500">Goods arriving from a supplier. The unit cost updates the moving-average cost at this location.</p>
        <x-field label="Location" name="location_id">
            <select name="location_id" required class="field"><x-select-options :options="$locations" :selected="old('location_id')" /></select>
        </x-field>
        <x-field label="Item" name="item_id">
            <select name="item_id" required class="field"><x-select-options :options="$items" :selected="old('item_id', request('item_id'))" :label="fn ($i) => $i->sku.' — '.$i->name" /></select>
        </x-field>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field label="Quantity" name="quantity">
                <input name="quantity" value="{{ old('quantity') }}" required inputmode="decimal" class="field">
            </x-field>
            <x-field label="Unit cost ($)" name="unit_cost">
                <input name="unit_cost" value="{{ old('unit_cost') }}" required inputmode="decimal" class="field">
            </x-field>
        </div>
        <x-field label="Supplier invoice / reference" name="reference">
            <input name="reference" value="{{ old('reference') }}" maxlength="64" class="field">
        </x-field>
        <x-field label="Note" name="note">
            <input name="note" value="{{ old('note') }}" maxlength="255" class="field">
        </x-field>
        <div class="flex justify-end"><button type="submit" class="btn-primary">Receive stock</button></div>
    </form>
</x-layouts.app>
