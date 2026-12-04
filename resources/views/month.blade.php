@extends('layouts.app')

@section('content')
@php
    $monthNames = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];
    $monthName = $monthNames[$month] ?? (string) $month;
    $prev = \Carbon\CarbonImmutable::create($year, $month, 1)->subMonth();
    $next = \Carbon\CarbonImmutable::create($year, $month, 1)->addMonth();
@endphp

<div class="print-header">
    <div>
        <p class="mono" style="font-size:9pt;letter-spacing:0.08em;text-transform:uppercase;color:#555;margin-bottom:4px;">Dia 20 — livro-caixa do mês</p>
        <h1>{{ $monthName }} de {{ $year }}</h1>
        <p style="font-size:10pt;color:#444;margin-top:4px;">{{ $business->name }} · CNPJ {{ $business->maskedCnpj() }}</p>
    </div>
    <div class="print-meta">
        <p>Gerado em {{ $now->format('d/m/Y') }}</p>
    </div>
</div>

<div class="page-header">
    <div>
        <a class="back-link no-print" href="{{ route('year.show', ['year' => $year]) }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
            <span>Voltar para {{ $year }}</span>
        </a>
        <p class="page-kicker">Mês</p>
        <h1 class="page-title">{{ $monthName }} <span class="muted" style="font-weight:400;">de</span> {{ $year }}</h1>
        <p class="page-subtitle">{{ $business->name }} <span class="muted">·</span> <span class="mono" style="font-size:0.875em;">{{ $business->maskedCnpj() }}</span></p>
    </div>
    <div class="page-actions no-print">
        <a class="btn btn-secondary btn-sm" href="{{ route('month.show', ['year' => $prev->year, 'month' => $prev->month]) }}" aria-label="Mês anterior, {{ $monthNames[$prev->month] }} de {{ $prev->year }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
            <span>{{ $monthNames[$prev->month] }}</span>
        </a>
        <a class="btn btn-secondary btn-sm" href="{{ route('month.show', ['year' => $next->year, 'month' => $next->month]) }}" aria-label="Próximo mês, {{ $monthNames[$next->month] }} de {{ $next->year }}">
            <span>{{ $monthNames[$next->month] }}</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><polyline points="9 6 15 12 9 18"/></svg>
        </a>
    </div>
</div>

<div class="card">
    <div class="ledger-head">
        <div>
            <h2 class="section-title">Obrigações do mês</h2>
            <p class="section-sub">O que vence em {{ mb_strtolower($monthName) }} de {{ $year }}, com registro de pagamento.</p>
        </div>
        <p class="mono muted" style="font-size:0.75rem;letter-spacing:0.04em;">{{ count($obligations) }} {{ count($obligations) === 1 ? 'item' : 'itens' }}</p>
    </div>

    @if (count($obligations) === 0)
        <div class="empty-state" style="padding:2.5rem 1rem;">
            <p class="empty-title">Nenhuma obrigação neste mês</p>
            <p class="empty-text">Para este MEI, não há DAS nem DASN com vencimento em {{ mb_strtolower($monthName) }} de {{ $year }}.</p>
        </div>
    @else
        <div class="ledger">
            <div class="ledger-table-wrap">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th scope="col">Obrigação</th>
                            <th scope="col">Competência</th>
                            <th scope="col">Vencimento</th>
                            <th scope="col">Situação</th>
                            <th scope="col">Pagamento / observação</th>
                            <th scope="col" class="no-print">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($obligations as $item)
                        <tr>
                            <td>
                                <span class="ledger-kind">{{ $item->obligation->kind->label() }}</span>
                            </td>
                            <td class="mono">{{ $item->obligation->competence }}</td>
                            <td>
                                <div class="mono">{{ $item->obligation->dueDateLabel() }}</div>
                                @if ($item->obligation->fallsOnNonBusinessDay)
                                    <div class="ledger-note">
                                        <span class="warn-dot" aria-hidden="true" style="display:inline-block;vertical-align:middle;margin-right:4px;"></span>
                                        <span>Dia sem expediente. Dia útil seguinte: <span class="mono">{{ $item->obligation->nextBusinessDayLabel() }}</span>.</span>
                                    </div>
                                    <div class="ledger-note">Recomendação conservadora: pagar até o dia útil anterior e confirmar no PGMEI.</div>
                                @endif
                            </td>
                            <td><x-stamp :status="$item->status" /></td>
                            <td>
                                @if ($item->payment)
                                    <div class="ledger-payment">
                                        <div><span class="muted">Pago em</span> <span class="mono">{{ $item->payment->paid_on?->format('d/m/Y') }}</span></div>
                                        @if ($item->payment->amount_cents !== null)
                                            <div><span class="muted">Valor</span> <span class="mono">R$ {{ number_format($item->payment->amount_cents / 100, 2, ',', '.') }}</span></div>
                                        @endif
                                        @if ($item->payment->note)
                                            <div class="ledger-note"><span class="muted">Obs.:</span> {{ $item->payment->note }}</div>
                                        @endif
                                    </div>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td class="no-print">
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
                                        Desfazer pagamento
                                    </button>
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
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile cards (same data, no horizontal scroll) --}}
            <div class="ledger-cards">
                @foreach ($obligations as $item)
                    <article class="ledger-card">
                        <div class="ledger-card-top">
                            <div>
                                <p class="ledger-kind">{{ $item->obligation->kind->label() }}</p>
                                <p class="mono muted" style="font-size:0.75rem;margin-top:0.125rem;">Competência {{ $item->obligation->competence }}</p>
                            </div>
                            <x-stamp :status="$item->status" />
                        </div>
                        <dl class="ledger-dl">
                            <div>
                                <dt>Vencimento</dt>
                                <dd class="mono">{{ $item->obligation->dueDateLabel() }}</dd>
                            </div>
                            @if ($item->obligation->fallsOnNonBusinessDay)
                                <div class="ledger-dl-full">
                                    <dt>Situação do dia</dt>
                                    <dd>Dia sem expediente. Dia útil seguinte: <span class="mono">{{ $item->obligation->nextBusinessDayLabel() }}</span>. Recomendação conservadora: pagar até o dia útil anterior e confirmar no PGMEI.</dd>
                                </div>
                            @endif
                            @if ($item->payment)
                                <div>
                                    <dt>Pago em</dt>
                                    <dd class="mono">{{ $item->payment->paid_on?->format('d/m/Y') }}</dd>
                                </div>
                                @if ($item->payment->amount_cents !== null)
                                    <div>
                                        <dt>Valor</dt>
                                        <dd class="mono">R$ {{ number_format($item->payment->amount_cents / 100, 2, ',', '.') }}</dd>
                                    </div>
                                @endif
                                @if ($item->payment->note)
                                    <div class="ledger-dl-full">
                                        <dt>Observação</dt>
                                        <dd>{{ $item->payment->note }}</dd>
                                    </div>
                                @endif
                            @endif
                        </dl>
                        <div class="ledger-card-actions no-print">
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
                                    Desfazer pagamento
                                </button>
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
                    </article>
                @endforeach
            </div>
        </div>
    @endif
</div>

<div class="print-footer">
    O Dia 20 não substitui o PGMEI nem um contador. Confira sempre no portal oficial. · Gerado em {{ $now->format('d/m/Y H:i') }}
</div>
@endsection
