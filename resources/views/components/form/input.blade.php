@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null])
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $name }}" class="label">{{ $label }}</label>@endif
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}"
        {{ $attributes->except('class')->class(['input', 'ring-rose-400' => $errors->has($name)]) }}>
    @if ($hint)<p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>@endif
    @error($name)<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
</div>
