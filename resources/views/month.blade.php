@extends('layouts.app')

@section('content')
@php
    $monthName = \Carbon\CarbonImmutable::create($year, $month, 1)->locale('pt_BR')->translatedFormat('F');
@endphp
<p><a href="{{ route('year.show', ['year' => $year]) }}">Voltar para {{ $year }}</a></p>
<h1>{{ ucfirst($monthName) }} de {{ $year }}</h1>
<p class="muted">{{ $business->name }} — CNPJ {{ $business->maskedCnpj() }}</p>

<div class="card">
    @if (count($obligations) === 0)
        <p class="muted">Nenhuma obrigação neste mês para este MEI.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Obrigação</th>
                    <th>Competência</th>
                    <th>Vencimento nominal</th>
                    <th>Situação</th>
                    <th>Pagamento</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($obligations as $item)
                <tr>
                    <td>{{ $item->obligation->kind->label() }}</td>
                    <td>{{ $item->obligation->competence }}</td>
                    <td>
                        {{ $item->obligation->dueDateLabel() }}
                        @if ($item->obligation->fallsOnNonBusinessDay)
                            <div class="warn">Cai em dia sem expediente. Dia útil seguinte: {{ $item->obligation->nextBusinessDayLabel() }}.</div>
                            <div class="muted">Recomendação conservadora: pagar até o dia útil anterior e confirmar no PGMEI.</div>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $item->status === \App\Domain\Obligations\ObligationStatus::Paid ? 'badge-paid' : ($item->status === \App\Domain\Obligations\ObligationStatus::Overdue ? 'badge-overdue' : ($item->status === \App\Domain\Obligations\ObligationStatus::DueSoon ? 'badge-soon' : '')) }}">
                            {{ $item->status->label() }}
                        </span>
                    </td>
                    <td>
                        @if ($item->payment)
                            <div>Pago em {{ $item->payment->paid_on?->format('d/m/Y') }}</div>
                            @if ($item->payment->amount_cents !== null)
                                <div class="muted">Valor: R$ {{ number_format($item->payment->amount_cents / 100, 2, ',', '.') }}</div>
                            @endif
                            @if ($item->payment->note)
                                <div class="muted">Obs.: {{ $item->payment->note }}</div>
                            @endif
                            <form method="POST" action="{{ route('payments.destroy', ['business' => $business, 'payment' => $item->payment]) }}" style="margin-top:8px;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-secondary">Desfazer pagamento</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('payments.store', ['business' => $business]) }}">
                                @csrf
                                <input type="hidden" name="kind" value="{{ $item->obligation->kind->value }}">
                                <input type="hidden" name="competence" value="{{ $item->obligation->competence }}">
                                <label for="paid_on_{{ $item->obligation->kind->value }}_{{ $item->obligation->competence }}">Data do pagamento</label>
                                <input id="paid_on_{{ $item->obligation->kind->value }}_{{ $item->obligation->competence }}" name="paid_on" type="date" value="{{ $now->format('Y-m-d') }}" required>
                                <label for="amount_{{ $item->obligation->kind->value }}_{{ $item->obligation->competence }}">Valor pago (centavos, opcional)</label>
                                <input id="amount_{{ $item->obligation->kind->value }}_{{ $item->obligation->competence }}" name="amount_cents" type="number" min="0" step="1">
                                <label for="note_{{ $item->obligation->kind->value }}_{{ $item->obligation->competence }}">Observação (opcional)</label>
                                <textarea id="note_{{ $item->obligation->kind->value }}_{{ $item->obligation->competence }}" name="note" rows="2" maxlength="1000"></textarea>
                                <p style="margin-top:8px;"><button type="submit">Marcar como pago</button></p>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
