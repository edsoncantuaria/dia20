@props([
    'status',
    'label' => null,
])
@php
    $value = is_string($status) ? $status : $status->value;
    $text = $label ?? (is_string($status) ? match ($status) {
        'paid' => 'Pago',
        'overdue' => 'Atrasado',
        'due_soon' => 'Vence em breve',
        default => 'Em aberto',
    } : $status->label());
    $cls = match ($value) {
        'paid' => 'st-pago',
        'overdue' => 'st-atrasado',
        'due_soon' => 'st-vencendo',
        default => 'st-aberto',
    };
@endphp
<span {{ $attributes->merge(['class' => 'selo '.$cls]) }}><span class="ponto" aria-hidden="true"></span>{{ $text }}</span>
