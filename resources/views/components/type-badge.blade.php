@props(['type'])

<span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset {{ $type->badgeClasses() }}">{{ $type->label() }}</span>
