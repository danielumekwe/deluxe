@props(['status'])
<span {{ $attributes->class(['inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold', $status->color()]) }}>{{ $status->label() }}</span>
