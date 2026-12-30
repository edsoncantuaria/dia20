@props([
    'id' => null,
    'name' => null,
    'label' => '',
    'value' => '',
    'options' => [],
    'required' => false,
    'model' => null,
])
@php
    $optionList = collect($options)->map(fn ($label, $val) => ['value' => (string) $val, 'label' => (string) $label])->values();
    $currentLabel = $optionList->firstWhere('value', (string) $value)['label'] ?? ($optionList->first()['label'] ?? '');
@endphp
<div class="combobox" x-data="{ open: false, value: @js((string) $value), label: @js($currentLabel) }" @click.outside="open = false" @keydown.escape="open = false">
    @if ($name)
        <input type="hidden" name="{{ $name }}" :value="value">
    @endif
    <button
        type="button"
        @if ($id) id="{{ $id }}" @endif
        class="combobox-btn"
        aria-haspopup="listbox"
        :aria-expanded="open ? 'true' : 'false'"
        :aria-label="{{ \Illuminate\Support\Js::from($label.': ') }} + {{ $model ? $model." + 'x'" : 'label' }}"
        @click="open = !open"
    >
        <span @if ($model) x-text="({{ $model }} + 'x')" @else x-text="label" @endif>{{ $currentLabel }}</span>
        <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" style="flex:none"><path data-morph-chev d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>
    <div class="combobox-pop" role="listbox" aria-label="{{ $label }}" x-show="open" x-cloak>
        @foreach ($optionList as $option)
            <button
                type="button"
                role="option"
                :aria-selected="{{ $model ? $model.' == '.(is_numeric($option['value']) ? $option['value'] : "'".$option['value']."'") : "value === '".addslashes($option['value'])."'" }} ? 'true' : 'false'"
                @click="{{ $model ? $model.' = '.(is_numeric($option['value']) ? $option['value'] : "'".addslashes($option['value'])."'") : "value = '".addslashes($option['value'])."'; label = '".addslashes($option['label'])."'" }}; open = false"
            >{{ $option['label'] }}</button>
        @endforeach
    </div>
</div>
