@extends('layouts.app')

@section('content')
<h1>Ano {{ $year }}</h1>
<p class="muted">{{ $business->name }} — CNPJ {{ $business->maskedCnpj() }}</p>

<div class="card">
    <p>
        <a class="btn btn-secondary" href="{{ route('year.show', ['year' => $year - 1]) }}">Ano anterior</a>
        <a class="btn btn-secondary" href="{{ route('year.show', ['year' => $year + 1]) }}">Próximo ano</a>
        <a class="btn btn-secondary" href="{{ route('export.ics', ['business' => $business, 'year' => $year]) }}">Exportar .ics</a>
        <a class="btn btn-secondary" href="{{ route('export.csv', ['business' => $business, 'year' => $year]) }}">Exportar CSV</a>
    </p>
</div>

<div class="card">
    <h2>O que vence agora</h2>
    @if (count($upcoming) === 0)
        <p class="muted">Nenhuma obrigação vencendo nos próximos 7 dias ou atrasada.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Tipo</th>
                    <th>Competência</th>
                    <th>Vencimento</th>
                    <th>Status</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($upcoming as $item)
                <tr>
                    <td>{{ $item->obligation->kind->label() }}</td>
                    <td>{{ $item->obligation->competence }}</td>
                    <td>
                        {{ $item->obligation->dueDateLabel() }}
                        @if ($item->obligation->fallsOnNonBusinessDay)
                            <div class="muted">Cai em dia sem expediente. Dia útil seguinte: {{ $item->obligation->nextBusinessDayLabel() }}.</div>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $item->status->value === 'overdue' ? 'badge-overdue' : 'badge-soon' }}">{{ $item->status->label() }}</span>
                    </td>
                    <td>
                        @if ($item->payment)
                            <form method="POST" action="{{ route('payments.destroy', ['business' => $business, 'payment' => $item->payment]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-secondary">Desfazer</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('payments.store', ['business' => $business]) }}">
                                @csrf
                                <input type="hidden" name="kind" value="{{ $item->obligation->kind->value }}">
                                <input type="hidden" name="competence" value="{{ $item->obligation->competence }}">
                                <input type="hidden" name="paid_on" value="{{ $now->format('Y-m-d') }}">
                                <button type="submit">Marcar como pago</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>

<h2>Meses</h2>
<div class="grid">
@foreach (range(1, 12) as $m)
    @php
        $items = $byMonth[$m] ?? [];
        $monthName = \Carbon\CarbonImmutable::create($year, $m, 1)->locale('pt_BR')->translatedFormat('F');
    @endphp
    <div class="card">
        <h3 style="margin-top:0;">
            <a href="{{ route('month.show', ['year' => $year, 'month' => $m]) }}">{{ ucfirst($monthName) }}</a>
        </h3>
        @if (count($items) === 0)
            <p class="muted">Sem obrigações.</p>
        @else
            <ul style="padding-left:18px;">
            @foreach ($items as $item)
                <li>
                    <strong>{{ $item->obligation->kind->label() }}</strong>
                    — dia {{ $item->obligation->nominalDueDate->format('d') }}
                    <span class="badge {{ $item->status === \App\Domain\Obligations\ObligationStatus::Paid ? 'badge-paid' : ($item->status === \App\Domain\Obligations\ObligationStatus::Overdue ? 'badge-overdue' : ($item->status === \App\Domain\Obligations\ObligationStatus::DueSoon ? 'badge-soon' : '')) }}">
                        {{ $item->status->label() }}
                    </span>
                    @if ($item->obligation->fallsOnNonBusinessDay)
                        <div class="muted">Dia sem expediente. Dia útil seguinte: {{ $item->obligation->nextBusinessDayLabel() }}.</div>
                    @endif
                </li>
            @endforeach
            </ul>
        @endif
    </div>
@endforeach
</div>
@endsection
