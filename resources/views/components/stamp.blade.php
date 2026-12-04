@props(['status'])
@php
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $label = $status instanceof \App\Domain\Obligations\ObligationStatus ? $status->label() : $value;
    $class = match ($value) {
        'paid' => 'stamp-paid',
        'overdue' => 'stamp-overdue',
        'due_soon' => 'stamp-soon',
        default => 'stamp-open',
    };
@endphp
<span class="stamp {{ $class }}">{{ $label }}</span>
