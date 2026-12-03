<x-layouts.app title="Stock count">
    <form method="POST" action="{{ route('counts.store') }}" class="card max-w-xl space-y-4 p-6">
        @csrf
        <p class="text-sm text-slate-500">Enter what is physically on the shelf. The difference from the books is posted as an adjustment at the current average cost.</p>
        <x-field label="Location" name="location_id">
            <select name="location_id" required class="field"><x-select-options :options="$locations" :selected="old('location_id')" /></select>
        </x-field>
        <x-field label="Item" name="item_id">
            <select name="item_id" required class="field"><x-select-options :options="$items" :selected="old('item_id', request('item_id'))" :label="fn ($i) => $i->sku.' — '.$i->name" /></select>
        </x-field>
        <x-field label="Counted quantity" name="counted_quantity">
            <input name="counted_quantity" value="{{ old('counted_quantity') }}" required inputmode="decimal" class="field">
        </x-field>
        <x-field label="Note" name="note">
            <input name="note" value="{{ old('note') }}" maxlength="255" placeholder="e.g. Monthly count, damaged packaging" class="field">
        </x-field>
        <div class="flex justify-end"><button type="submit" class="btn-primary">Record count</button></div>
    </form>
</x-layouts.app>
