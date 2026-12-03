<x-layouts.app title="Transfer">
    <form method="POST" action="{{ route('transfers.store') }}" class="card max-w-xl space-y-4 p-6">
        @csrf
        <p class="text-sm text-slate-500">Moves stock between locations in one step. It arrives at the source's average cost; both sides are posted together or not at all.</p>
        <x-field label="Item" name="item_id">
            <select name="item_id" required class="field"><x-select-options :options="$items" :selected="old('item_id', request('item_id'))" :label="fn ($i) => $i->sku.' — '.$i->name" /></select>
        </x-field>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field label="From" name="from_location_id">
                <select name="from_location_id" required class="field"><x-select-options :options="$locations" :selected="old('from_location_id')" /></select>
            </x-field>
            <x-field label="To" name="to_location_id">
                <select name="to_location_id" required class="field"><x-select-options :options="$locations" :selected="old('to_location_id')" /></select>
            </x-field>
        </div>
        <x-field label="Quantity" name="quantity">
            <input name="quantity" value="{{ old('quantity') }}" required inputmode="decimal" class="field">
        </x-field>
        <x-field label="Note" name="note">
            <input name="note" value="{{ old('note') }}" maxlength="255" class="field">
        </x-field>
        <div class="flex justify-end"><button type="submit" class="btn-primary">Transfer stock</button></div>
    </form>
</x-layouts.app>
