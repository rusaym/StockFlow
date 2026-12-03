<x-layouts.app title="Issue / sale">
    <form method="POST" action="{{ route('issues.store') }}" class="card max-w-xl space-y-4 p-6">
        @csrf
        <p class="text-sm text-slate-500">Stock leaving a location: a sale, internal use or write-off. It leaves at the current average cost.</p>
        <x-field label="Location" name="location_id">
            <select name="location_id" required class="field"><x-select-options :options="$locations" :selected="old('location_id')" /></select>
        </x-field>
        <x-field label="Item" name="item_id">
            <select name="item_id" required class="field"><x-select-options :options="$items" :selected="old('item_id', request('item_id'))" :label="fn ($i) => $i->sku.' — '.$i->name" /></select>
        </x-field>
        <x-field label="Quantity" name="quantity">
            <input name="quantity" value="{{ old('quantity') }}" required inputmode="decimal" class="field">
        </x-field>
        <x-field label="Reference" name="reference" hint="Sales receipt, order or work order number.">
            <input name="reference" value="{{ old('reference') }}" maxlength="64" class="field">
        </x-field>
        <x-field label="Note" name="note">
            <input name="note" value="{{ old('note') }}" maxlength="255" class="field">
        </x-field>
        <div class="flex justify-end"><button type="submit" class="btn-primary">Issue stock</button></div>
    </form>
</x-layouts.app>
