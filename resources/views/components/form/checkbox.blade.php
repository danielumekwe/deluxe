@props(['name', 'label', 'checked' => false, 'value' => '1'])
<label class="flex items-center gap-2 text-sm text-slate-700">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked(old($name, $checked)) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" {{ $attributes }}>
    {{ $label }}
</label>
