@props([
    'status',
    'label' => null,
])
@php
    $value = is_string($status) ? $status : $status->value;
    $text = $label ?? (is_string($status) ? match ($status) {
        'paid' => __('Pago'),
        'overdue' => __('Atrasado'),
        'due_soon' => __('Vence em breve'),
        default => __('Em aberto'),
    } : $status->label());
    $cls = match ($value) {
        'paid' => 'st-pago',
        'overdue' => 'st-atrasado',
        'due_soon' => 'st-vencendo',
        default => 'st-aberto',
    };
@endphp
<span {{ $attributes->merge(['class' => 'selo '.$cls]) }}><span class="ponto" aria-hidden="true"></span>{{ $text }}</span>
