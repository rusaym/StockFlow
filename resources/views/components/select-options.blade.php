@props(['options', 'selected' => null, 'placeholder' => 'Choose…', 'label' => fn ($option) => $option->name])

<option value="">{{ $placeholder }}</option>
@foreach ($options as $option)
    <option value="{{ $option->id }}" @selected((string) $selected === (string) $option->id)>{{ $label($option) }}</option>
@endforeach
