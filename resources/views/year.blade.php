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
            <x-info-popover label="Valores da guia em {{ MeiReference::DAS_REFERENCE_YEAR }}">
                {{ MeiReference::dasGuideSummary() }}
            </x-info-popover>
        </h1>
        <p class="lead">Um mês por linha: o dia 20, para onde ele vai e a situação.</p>
        @php
            $nextDas = collect($dasRows)->first(fn ($presenter) => $presenter->status !== ObligationStatus::Paid);
            $nextDasMonth = $nextDas ? collect($dasRows)->search(fn ($presenter) => $presenter === $nextDas) : null;
        @endphp
        @if ($nextDas)
            <p style="margin-top:14px;">
                <a class="btn" href="{{ route('month.show', ['year' => $year, 'month' => $nextDasMonth]) }}">Abrir próximo DAS · {{ MeiReference::monthName((int) $nextDasMonth) }}</a>
            </p>
        @endif
        <nav class="regua-ano" aria-label="Meses de {{ $year }}">
            @foreach ($dasRows as $monthNumber => $presenter)
                <a href="{{ route('month.show', ['year' => $year, 'month' => $monthNumber]) }}" class="regua-mes {{ $presenter->status->value }}" aria-label="{{ mb_substr(MeiReference::monthName($monthNumber), 0, 3) }} · {{ MeiReference::monthName($monthNumber) }}">
                    <span class="regua-dot"></span>{{ mb_substr(MeiReference::monthName($monthNumber), 0, 3) }}
                </a>
            @endforeach
        </nav>
    </section>

    @if ($dasnPresenter)
        @php
            $dasnDue = \Carbon\CarbonImmutable::instance($dasnPresenter->obligation->nominalDueDate);
            $dasnDays = (int) $now->startOfDay()->diffInDays($dasnDue->startOfDay(), false);
        @endphp
        @if ($dasnPresenter->status === ObligationStatus::Paid || $dasnDays <= 60)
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
        @else
            <p class="dasn-discreta animar d1">DASN-SIMEI · faltam {{ $dasnDays }} dias · <a href="{{ route('dasn.show', ['business' => $business, 'year' => $year]) }}">Ver o que falta</a></p>
        @endif
    @endif

    <div class="controles animar d1">
        <div class="combobox ano-combobox" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
            <button type="button" class="combobox-btn" aria-haspopup="listbox" :aria-expanded="open ? 'true' : 'false'" aria-label="Ano {{ $year }}" @click="open = !open">
                <span>{{ $year }}</span><svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" style="flex:none"><path data-morph-chev d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <div class="combobox-pop" role="listbox" aria-label="Ano" x-show="open" x-cloak>
                @foreach ([$year - 1, $year, $year + 1] as $optionYear)
                    <a role="option" aria-selected="{{ $optionYear === $year ? 'true' : 'false' }}" href="{{ route('year.show', ['year' => $optionYear]) }}">{{ $optionYear }}</a>
                @endforeach
            </div>
        </div>

        <div class="filtro" role="group" aria-label="Filtrar por situação">
            <button type="button" :aria-pressed="filtro === 'todos' ? 'true' : 'false'" @click="filtro = 'todos'">Todos</button>
            <button type="button" :aria-pressed="filtro === 'pendentes' ? 'true' : 'false'" @click="filtro = 'pendentes'">Pendentes</button>
            <button type="button" :aria-pressed="filtro === 'pagos' ? 'true' : 'false'" @click="filtro = 'pagos'">Pagos</button>
        </div>

        <details class="exp-menu">
            <summary class="btn-mini" aria-label="Exportar">…</summary>
            <div class="exp-pop" role="menu">
                <a role="menuitem" href="{{ route('export.ics', ['business' => $business, 'year' => $year]) }}">Exportar .ics</a>
                <a role="menuitem" href="{{ route('export.csv', ['business' => $business, 'year' => $year]) }}">Exportar CSV</a>
            </div>
        </details>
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
        <button type="button" class="resumo-num" @click="filtro = 'pagos'"><b>{{ $counts['paid'] }} pagos</b></button> · <button type="button" class="resumo-num" @click="filtro = 'pendentes'"><b>{{ $counts['overdue'] }} atrasados</b></button> · <button type="button" class="resumo-num" @click="filtro = 'pendentes'"><b>{{ $counts['due_soon'] }} vencendo</b></button> · <button type="button" class="resumo-num" @click="filtro = 'pendentes'"><b>{{ $counts['open'] }} em aberto</b></button>.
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
