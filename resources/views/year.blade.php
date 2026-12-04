@extends('layouts.app')

@section('content')
@php
    $monthNames = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];
    $today = $now;
@endphp

<div class="print-header">
    <div>
        <p class="mono" style="font-size:9pt;letter-spacing:0.08em;text-transform:uppercase;color:#555;margin-bottom:4px;">Dia 20 — folha de prazos do ano</p>
        <h1>{{ $business->name }}</h1>
        <p style="font-size:10pt;color:#444;margin-top:4px;">CNPJ {{ $business->maskedCnpj() }}</p>
    </div>
    <div class="print-meta">
        <p>Ano-calendário {{ $year }}</p>
        <p>Gerado em {{ $today->format('d/m/Y') }}</p>
    </div>
</div>

<div class="page-header">
    <div>
        <p class="page-kicker">Ano-calendário</p>
        <h1 class="page-title">Ano {{ $year }}</h1>
        <p class="page-subtitle">{{ $business->name }} <span class="muted">·</span> <span class="mono" style="font-size:0.875em;">{{ $business->maskedCnpj() }}</span></p>
    </div>
    <div class="page-actions no-print">
        <a class="btn btn-secondary btn-sm" href="{{ route('year.show', ['year' => $year - 1]) }}" aria-label="Ano anterior, {{ $year - 1 }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
            <span>{{ $year - 1 }}</span>
        </a>
        <a class="btn btn-secondary btn-sm" href="{{ route('year.show', ['year' => $year + 1]) }}" aria-label="Próximo ano, {{ $year + 1 }}">
            <span>{{ $year + 1 }}</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><polyline points="9 6 15 12 9 18"/></svg>
        </a>
    </div>
</div>

@if ($revenueSummary)
    <div class="card card-pad no-print" style="margin-bottom:1.25rem;display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap;">
        <div>
            <p class="muted" style="font-size:0.75rem;text-transform:uppercase;letter-spacing:0.04em;margin-bottom:0.25rem;">Faturamento de {{ $year }}</p>
            <p style="font-size:0.9375rem;color:var(--color-ink-muted);">
                Acumulado <span class="mono">R$ {{ number_format($revenueSummary['total'] / 100, 2, ',', '.') }}</span>
                de <span class="mono">R$ {{ number_format($revenueSummary['limit'] / 100, 2, ',', '.') }}</span>.
                <span class="muted">{{ $revenueSummary['band']->label() }}.</span>
            </p>
        </div>
        <a class="btn btn-secondary btn-sm" href="{{ route('revenues.index', ['business' => $business, 'year' => $year]) }}">Ver faturamento</a>
    </div>
@endif

<div class="year-layout">
    <section class="year-calendar" aria-labelledby="grade-titulo">
        <div class="section-head">
            <div>
                <h2 id="grade-titulo" class="section-title">Os 12 meses</h2>
                <p class="section-sub">O dia <span class="mono">20</span> é o vencimento do DAS. Cada mês mostra o que cabe ali.</p>
            </div>
            <div class="section-actions no-print">
                <a class="btn btn-secondary btn-sm" href="{{ route('export.ics', ['business' => $business, 'year' => $year]) }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Exportar .ics</span>
                </a>
                <a class="btn btn-secondary btn-sm" href="{{ route('export.csv', ['business' => $business, 'year' => $year]) }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/></svg>
                    <span>Exportar CSV</span>
                </a>
                <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    <span>Imprimir</span>
                </button>
            </div>
        </div>

        <div class="cal-grid" role="list" aria-label="Meses de {{ $year }}">
            @foreach (range(1, 12) as $m)
                @php
                    $items = $byMonth[$m] ?? [];
                    $name = $monthNames[$m];
                    $monthDate = \Carbon\CarbonImmutable::create($year, $m, 1);
                    $daysInMonth = $monthDate->daysInMonth;
                    $startWeekday = (int) $monthDate->dayOfWeekIso; // 1=Mon..7=Sun
                    // pick the "main" status for the day 20 marker
                    $markerClass = '';
                    $hasOverdue = collect($items)->contains(fn($i) => $i->status === \App\Domain\Obligations\ObligationStatus::Overdue);
                    $hasSoon = collect($items)->contains(fn($i) => $i->status === \App\Domain\Obligations\ObligationStatus::DueSoon);
                    $allPaid = count($items) > 0 && collect($items)->every(fn($i) => $i->status === \App\Domain\Obligations\ObligationStatus::Paid);
                    if ($hasOverdue) $markerClass = 'is-overdue';
                    elseif ($hasSoon) $markerClass = 'is-soon';
                    elseif ($allPaid) $markerClass = 'is-paid';
                @endphp
                <a class="cal-month" role="listitem" href="{{ route('month.show', ['year' => $year, 'month' => $m]) }}">
                    <div class="cal-month-top">
                        <div>
                            <p class="cal-month-name">{{ $name }}</p>
                            <p class="cal-month-count muted mono">{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}/{{ $year }}</p>
                        </div>
                        <span class="cal-day20 {{ $markerClass }}" aria-label="Dia 20">20</span>
                    </div>

                    <div class="mini-cal" aria-hidden="true">
                        <span class="mc-head">S</span><span class="mc-head">T</span><span class="mc-head">Q</span><span class="mc-head">Q</span><span class="mc-head">S</span><span class="mc-head">S</span><span class="mc-head">D</span>
                        @for ($i = 1; $i < $startWeekday; $i++)
                            <span></span>
                        @endfor
                        @for ($d = 1; $d <= $daysInMonth; $d++)
                            <span class="{{ $d === 20 ? 'mc-20' : 'mc-day' }}">{{ $d }}</span>
                        @endfor
                    </div>

                    <div class="cal-items">
                        @if (count($items) === 0)
                            <p class="cal-empty">Sem obrigações</p>
                        @else
                            @foreach ($items as $item)
                                <div class="cal-item">
                                    <span class="cal-item-label">{{ $item->obligation->kind->label() }}</span>
                                    <x-stamp :status="$item->status" />
                                </div>
                                @if ($item->obligation->fallsOnNonBusinessDay)
                                    <p class="cal-note">Dia 20 sem expediente. Dia útil seguinte: <span class="mono">{{ $item->obligation->nextBusinessDayLabel() }}</span>.</p>
                                @endif
                            @endforeach
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
        <p class="cal-footnote">Quando o dia 20 cai em fim de semana ou feriado nacional, o Dia 20 mostra a data nominal e o dia útil seguinte. A recomendação conservadora é pagar até o dia útil anterior e confirmar no PGMEI.</p>
    </section>

    <aside class="year-side" aria-labelledby="vence-agora-titulo">
        <div class="side-card card">
            <div class="side-card-head">
                <p class="page-kicker">Atenção</p>
                <h2 id="vence-agora-titulo" class="section-title">O que vence agora</h2>
                <p class="section-sub">Obrigações atrasadas ou que vencem nos próximos 7 dias.</p>
            </div>

            @if (count($upcoming) === 0)
                <div class="empty-state">
                    <div class="empty-mark" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                    <p class="empty-title">Nada vencendo agora</p>
                    <p class="empty-text">Quando houver algo perto do prazo ou atrasado, aparece aqui.</p>
                </div>
            @else
                <ul class="upcoming-list">
                    @foreach ($upcoming as $item)
                        <li class="upcoming-item">
                            <div class="upcoming-top">
                                <div>
                                    <p class="upcoming-kind">{{ $item->obligation->kind->label() }}</p>
                                    <p class="upcoming-comp mono">Competência {{ $item->obligation->competence }}</p>
                                </div>
                                <x-stamp :status="$item->status" />
                            </div>
                            <div class="upcoming-due">
                                <span class="muted">Vencimento</span>
                                <span class="mono">{{ $item->obligation->dueDateLabel() }}</span>
                            </div>
                            @if ($item->obligation->fallsOnNonBusinessDay)
                                <p class="upcoming-note">
                                    <span class="warn-dot" aria-hidden="true"></span>
                                    <span>Dia sem expediente. Dia útil seguinte: <span class="mono">{{ $item->obligation->nextBusinessDayLabel() }}</span>.</span>
                                </p>
                            @endif
                            <div class="upcoming-actions no-print">
                                @if ($item->payment)
                                    <button type="button"
                                        class="btn btn-secondary btn-sm"
                                        @click="$dispatch('dia20-confirm', {
                                            title: 'Desfazer pagamento',
                                            message: 'O registro de pagamento de {{ $item->obligation->kind->label() }} (competência {{ $item->obligation->competence }}) será removido. A obrigação voltará a ficar em aberto.',
                                            confirmLabel: 'Desfazer pagamento',
                                            cancelLabel: 'Cancelar',
                                            danger: false,
                                            action: '{{ route('payments.destroy', ['business' => $business, 'payment' => $item->payment]) }}',
                                            method: 'DELETE',
                                            fields: {},
                                            trigger: $el
                                        })">
                                        Desfazer
                                    </button>
                                    <span class="muted" style="font-size:0.8125rem;">Pago em <span class="mono">{{ $item->payment->paid_on?->format('d/m/Y') }}</span></span>
                                @else
                                    <button type="button"
                                        class="btn btn-sm"
                                        @click="$dispatch('dia20-pay', {
                                            action: '{{ route('payments.store', ['business' => $business]) }}',
                                            kind: '{{ $item->obligation->kind->value }}',
                                            competence: '{{ $item->obligation->competence }}',
                                            label: '{{ $item->obligation->kind->label() }} — {{ $item->obligation->competence }}',
                                            paidOn: '{{ $now->format('Y-m-d') }}',
                                            trigger: $el
                                        })">
                                        Marcar como pago
                                    </button>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="side-note card">
            <p class="side-note-label mono">Lembrete</p>
            <p class="side-note-text">O Dia 20 não substitui o PGMEI nem um contador. Para gerar a guia e pagar, use o portal oficial.</p>
        </div>
    </aside>
</div>

<div class="print-footer">
    O Dia 20 não substitui o PGMEI nem um contador. Confira sempre no portal oficial. · Gerado em {{ $today->format('d/m/Y H:i') }}
</div>
@endsection
