@props(['name', 'label', 'key', 'hint' => null])
@php($masked = \App\Models\Setting::mask($key))
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="label">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="password" autocomplete="new-password" value=""
        placeholder="{{ $masked ? 'Saved ('.$masked.'). Leave blank to keep' : 'Not set' }}"
        {{ $attributes->except('class')->class(['input font-mono', 'ring-rose-400' => $errors->has($name)]) }}>
    <div class="mt-1 flex items-center justify-between gap-3">
        @if ($hint)<p class="text-xs text-slate-500">{{ $hint }}</p>@else<span></span>@endif
        @if ($masked)
            <label class="flex shrink-0 items-center gap-1.5 text-xs text-slate-500"><input type="checkbox" name="clear_{{ $name }}" value="1" class="h-3.5 w-3.5 rounded border-slate-300 text-rose-600"> Remove saved value</label>
        @endif
    </div>
    @error($name)<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
</div>
