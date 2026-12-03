@props(['name', 'label' => null, 'value' => null, 'rows' => 3])
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $name }}" class="label">{{ $label }}</label>@endif
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->except('class')->class(['input', 'ring-rose-400' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>
    @error($name)<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
</div>
