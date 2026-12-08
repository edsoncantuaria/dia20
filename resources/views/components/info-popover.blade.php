@props([
    'label' => 'Mais informações',
    'dir' => false,
])
<span class="info {{ $dir ? 'dir' : '' }}"><button class="info-btn" type="button" aria-expanded="false" aria-label="{{ $label }}">i</button><span class="popover" hidden>{{ $slot }}</span></span>
