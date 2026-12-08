@extends('layouts.app', ['title' => 'DAS '.$year])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;
    use App\Domain\Obligations\ObligationStatus;

    $todayFormatted = $now->format('j').' de '.strtolower(MeiReference::monthName((int) $now->format('n'))).' de '.$now->format('Y');
    $guideLabel = MeiReference::formatBrl($guideCents);
@endphp

<div class="wrap" x-data="yearFilter()">
    <section class="pagina animar">
        <p class="eyebrow">DAS-MEI · {{ $year }} · {{ $business->name }} · <span class="hoje">hoje, {{ $todayFormatted }}</span></p>
        <h1>
            Ano {{ $year }}
            <x-info-popover label="Valores da guia em 2026">
                Em 2026 a guia custa R$ 82,05 (comércio), R$ 86,05 (serviços) ou R$ 87,05 (comércio e serviços).
            </x-info-popover>
        </h1>
        <p class="lead">Um mês por linha: o dia 20, para onde ele vai e a situação.</p>
    </section>

    @if ($dasnPresenter)
        @php
            $dasnDue = \Carbon\CarbonImmutable::instance($dasnPresenter->obligation->nominalDueDate);
            $dasnDays = (int) $now->startOfDay()->diffInDays($dasnDue->startOfDay(), false);
        @endphp
        <div class="dasn animar d1">
            <span class="rot">DASN-SIMEI</span>
            <p>
                Declaração anual (ano-calendário {{ $dasnPresenter->obligation->competence }}): prazo oficial em <b>31 de maio</b>.
                <x-info-popover label="Confirmar o prazo da DASN">
                    {{ MeiReference::dasnConfirmPopover() }}
                </x-info-popover>
            </p>
            <span class="data">
                @if ($dasnPresenter->status === ObligationStatus::Paid)
                    Enviada
                @elseif ($dasnDays > 0)
                    faltam {{ $dasnDays }} {{ $dasnDays === 1 ? 'dia' : 'dias' }}
                @elseif ($dasnDays === 0)
                    vence hoje
                @else
                    prazo encerrado
                @endif
            </span>
            <a class="link-mes" href="{{ route('dasn.show', ['business' => $business, 'year' => $year]) }}">Ver o que falta →</a>
        </div>
    @endif

    <div class="controles animar d1">
        <div class="segmento" role="group" aria-label="Ano">
            <a href="{{ route('year.show', ['year' => $year - 1]) }}">{{ $year - 1 }}</a>
            <a href="{{ route('year.show', ['year' => $year]) }}" aria-current="page">{{ $year }}</a>
            <a href="{{ route('year.show', ['year' => $year + 1]) }}">{{ $year + 1 }}</a>
        </div>

        <div class="filtro" role="group" aria-label="Filtrar por situação">
            <button type="button" :aria-pressed="filtro === 'todos' ? 'true' : 'false'" @click="filtro = 'todos'">Todos</button>
            <button type="button" :aria-pressed="filtro === 'pendentes' ? 'true' : 'false'" @click="filtro = 'pendentes'">Pendentes</button>
            <button type="button" :aria-pressed="filtro === 'pagos' ? 'true' : 'false'" @click="filtro = 'pagos'">Pagos</button>
        </div>

        <div class="exp">
            <a class="btn-mini" href="{{ route('export.ics', ['business' => $business, 'year' => $year]) }}">Exportar .ics</a>
            <a class="btn-mini" href="{{ route('export.csv', ['business' => $business, 'year' => $year]) }}">Exportar CSV</a>
        </div>
    </div>

    <div class="tabela animar d2">
        <table>
            <thead>
                <tr>
                    <th>Mês</th>
                    <th>Vencimento</th>
                    <th>Guia</th>
                    <th>Situação</th>
                    <th class="num col-acao">Ação</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dasRows as $monthNumber => $presenter)
                    @php
                        $ob = $presenter->obligation;
                        $statusVal = $presenter->status->value;
                        $monthName = MeiReference::monthName($monthNumber);
                        $nominalShort = MeiReference::formatShortDate($ob->nominalDueDate);
                        $nextShort = MeiReference::formatShortDate($ob->nextBusinessDay);
                        $reason = MeiReference::nonBusinessReason($ob->nominalDueDate);
                        $monthUrl = route('month.show', ['year' => $year, 'month' => $monthNumber]);
                    @endphp
                    <tr data-status="{{ $statusVal }}" :class="{ 'escondido': !matches('{{ $statusVal }}') }">
                        <td>
                            <div class="mes">
                                <a href="{{ $monthUrl }}" style="color:var(--ink);">{{ $monthName }}</a>
                                <small>Competência {{ MeiReference::competenceLabel($ob->competence) }}</small>
                            </div>
                        </td>
                        <td>
                            <div class="venc">
                                {{ $nominalShort }}
                                @if ($ob->fallsOnNonBusinessDay)
                                    <small>→ <span class="desloc">{{ $nextShort }}</span> · {{ $reason }}</small>
                                @endif
                            </div>
                        </td>
                        <td class="venc">{{ $guideLabel }}</td>
                        <td>
                            <x-stamp :status="$presenter->status" />
                        </td>
                        <td class="num col-acao">
                            <div class="acoes-linha">
                                @if ($presenter->status !== ObligationStatus::Paid)
                                    <button
                                        type="button"
                                        class="btn-mini"
                                        @click="$dispatch('dia20-pay', {
                                            action: '{{ route('payments.store', $business) }}',
                                            kind: '{{ $ob->kind->value }}',
                                            competence: '{{ $ob->competence }}',
                                            label: 'DAS-MEI · {{ $monthName }} {{ $year }}',
                                            paidOn: '{{ $now->toDateString() }}',
                                            trigger: $el
                                        })"
                                    >Marcar como pago</button>
                                @endif
                                <a class="link-mes" href="{{ $monthUrl }}">Abrir →</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="vazio">Nenhum vencimento de DAS-MEI em {{ $year }} para a data de abertura cadastrada.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="resumo-linha">
        <b>{{ $counts['paid'] }} pagos · {{ $counts['overdue'] }} atrasados · {{ $counts['due_soon'] }} vencendo · {{ $counts['open'] }} em aberto.</b>
        @if ($counts['overdue'] > 0)
            · <a href="{{ route('installments.show', ['business' => $business]) }}">{{ $counts['overdue'] }} {{ $counts['overdue'] === 1 ? 'atrasado' : 'atrasados' }} — ver como parcelar</a>
        @endif
        @if ($revenueSummary)
            · <a href="{{ route('revenues.index', ['business' => $business, 'year' => $year]) }}">Ver faturamento</a> ({{ MeiReference::formatBrl($revenueSummary['total']) }})
        @else
            · <a href="{{ route('revenues.index', ['business' => $business, 'year' => $year]) }}">Ver faturamento</a>
        @endif
    </p>
</div>
@endsection
