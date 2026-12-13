@extends('layouts.app', ['title' => $monthName.' de '.$year])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;
    use App\Domain\Obligations\ObligationStatus;

    $todayFormatted = $now->format('j').' de '.strtolower(MeiReference::monthName((int) $now->format('n'))).' de '.$now->format('Y');
    $guideLabel = MeiReference::formatBrl($guideCents);
    $activityShort = MeiReference::activityShortLabel($business->activity);

    $ob = $dasPresenter?->obligation;
    $effectiveDate = $ob ? ($ob->fallsOnNonBusinessDay ? $ob->nextBusinessDay : $ob->nominalDueDate) : null;
    $effectiveCarbon = $effectiveDate ? \Carbon\CarbonImmutable::instance($effectiveDate) : null;
    $nominalDay = $ob ? (int) $ob->nominalDueDate->format('j') : 20;
    $dasnDue = $dasnPresenter ? \Carbon\CarbonImmutable::instance($dasnPresenter->obligation->nominalDueDate) : null;
    $dasnDays = $dasnDue ? (int) $now->startOfDay()->diffInDays($dasnDue->startOfDay(), false) : null;
    $effectiveDay = $effectiveDate ? (int) $effectiveDate->format('j') : 20;
@endphp

<div class="wrap">
    <section class="pagina animar" style="padding-bottom:18px;">
        <p class="eyebrow">O mês · DAS-MEI · {{ $business->name }} · <span class="hoje">hoje, {{ $todayFormatted }}</span></p>
    </section>

    <div class="ficha-wrap">
        <div class="card ficha animar">
            <div class="topo-ficha">
                <h1>{{ $monthName }} de {{ $year }}</h1>
                @if ($dasPresenter)
                    <x-stamp :status="$dasPresenter->status" />
                @endif
                <div class="nav-mes">
                    <a href="{{ route('month.show', ['year' => $prevYear, 'month' => $prevMonth]) }}">← {{ $prevMonthName }}<span class="sr-only"> (mês anterior)</span></a>
                    <a href="{{ route('month.show', ['year' => $nextYear, 'month' => $nextMonth]) }}">{{ $nextMonthName }} →<span class="sr-only"> (próximo mês)</span></a>
                </div>
            </div>

            @if ($dasPresenter && $ob && $effectiveDate)
                <div class="deslocamento">
                    @if ($ob->fallsOnNonBusinessDay)
                        <div class="dia riscado">
                            <span class="num-riscado">{{ $nominalDay }}</span>
                            <small>{{ MeiReference::weekdayName($ob->nominalDueDate) }}, {{ $nominalDay }} de {{ strtolower($monthName) }}</small>
                        </div>
                        <div class="seta" aria-hidden="true">→</div>
                        <div class="dia util">
                            {{ $effectiveDay }}
                            <small>{{ MeiReference::formatShortDate($effectiveDate) }}</small>
                        </div>
                    @else
                        <div class="dia">
                            {{ $nominalDay }}
                            <small>{{ MeiReference::weekdayName($ob->nominalDueDate) }}, {{ $nominalDay }} de {{ strtolower($monthName) }} de {{ $year }}</small>
                        </div>
                    @endif
                </div>

                <p class="explica">
                    @if ($ob->fallsOnNonBusinessDay)
                        @php $reason = MeiReference::nonBusinessReason($ob->nominalDueDate); @endphp
                        O dia 20 cai {{ $reason === 'feriado' ? 'num feriado' : 'num '.$reason }} — o vencimento vai para <b>{{ MeiReference::formatShortDate($effectiveDate) }}</b>.
                    @else
                        O dia 20 cai numa {{ MeiReference::weekdayName($ob->nominalDueDate) }}. Vence no próprio dia 20.
                    @endif
                </p>

                <div class="fatos">
                    <div class="linha">
                        <span class="rot">Obrigação</span>
                        <span class="val">DAS-MEI</span>
                    </div>
                    <div class="linha">
                        <span class="rot">Competência</span>
                        <span class="val">{{ MeiReference::competenceLabel($ob->competence) }}</span>
                    </div>
                    <div class="linha">
                        <span class="rot">Guia do mês ({{ $activityShort }})</span>
                        <span class="val mono">{{ $guideLabel }}</span>
                    </div>
                    <div class="linha">
                        <span class="rot">Vence em</span>
                        <span class="val mono">{{ MeiReference::formatShortDate($effectiveDate) }}</span>
                    </div>
                    <div class="linha">
                        <span class="rot">Onde pagar</span>
                        <span class="val">
                            PGMEI ou app MEI · Pix ou boleto
                            <x-info-popover label="Sobre débito automático do DAS" :dir="true">
                                O MEI pode optar pelo débito automático do DAS no portal do Simples Nacional. A opção deve ser feita até 10 dias antes do vencimento.
                            </x-info-popover>
                        </span>
                    </div>
                </div>

                @if ($dasPresenter->payment)
                    <div class="pago-ok">
                        <span class="check" aria-hidden="true">✓</span>
                        <span>
                            Pago em {{ $dasPresenter->payment->paid_on?->format('d/m/Y') ?? 'data não informada' }}@if ($dasPresenter->payment->amount_cents) · {{ MeiReference::formatBrl($dasPresenter->payment->amount_cents) }}@endif.
                        </span>
                        <details class="exp-menu">
                            <summary aria-label="Mais ações do pagamento">…</summary>
                            <div class="exp-pop" role="menu">
                                <button
                                    role="menuitem"
                                    type="button"
                                    @click="$dispatch('dia20-confirm', {
                                        title: 'Desfazer pagamento?',
                                        message: 'O DAS-MEI de {{ $monthName }} de {{ $year }} voltará a ficar em aberto.',
                                        confirmLabel: 'Desfazer pagamento',
                                        cancelLabel: 'Cancelar',
                                        danger: true,
                                        action: '{{ route('payments.destroy', [$business, $dasPresenter->payment]) }}',
                                        method: 'DELETE',
                                        trigger: $el
                                    })"
                                >Desfazer pagamento</button>
                            </div>
                        </details>
                    </div>
                @endif

                @if ($dasPresenter->status === ObligationStatus::Overdue)
                    <p class="nota">
                        <b>Atrasado desde {{ MeiReference::formatShortDate($effectiveDate) }}.</b> O PGMEI recalcula multa e juros na guia.
                        <x-info-popover label="Quanto é a multa por atraso">
                            Multa de 0,33% ao dia, limitada a 20%, mais juros. O valor exato já vem calculado na guia do PGMEI.
                        </x-info-popover>
                        <a href="{{ route('installments.show', ['business' => $business]) }}">Ver como parcelar</a>
                    </p>
                @endif

                <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:18px;">
                    <a class="btn" href="{{ MeiReference::PGMEI_URL }}" target="_blank" rel="noopener">Emitir a guia no PGMEI ↗</a>
                    @if (! $dasPresenter->payment)
                        <button
                            class="btn btn-sec"
                            type="button"
                            @click="$dispatch('dia20-pay', {
                                action: '{{ route('payments.store', $business) }}',
                                kind: '{{ $ob->kind->value }}',
                                competence: '{{ $ob->competence }}',
                                label: 'DAS-MEI · {{ $monthName }} de {{ $year }}',
                                paidOn: '{{ $now->toDateString() }}',
                                trigger: $el
                            })"
                        >Marcar como pago</button>
                    @endif
                </div>
            @else
                <div class="vazio">Nenhum DAS-MEI previsto para {{ strtolower($monthName) }} de {{ $year }} (antes da data de abertura do MEI).</div>
            @endif

            <details style="margin-top:22px;">
                <summary style="cursor:pointer; font-weight:600; font-size:14.5px; color:var(--accent);">Ver os valores da guia em {{ MeiReference::DAS_REFERENCE_YEAR }}</summary>
                <table class="valores-guia">
                    <tr class="{{ $business->activity === 'comercio_industria' ? 'destaque' : '' }}">
                        <td>Comércio / indústria @if($business->activity === 'comercio_industria')<span class="tag">O SEU</span>@endif</td>
                        <td>{{ MeiReference::formatBrl(MeiReference::dasAmountCents('comercio_industria')) }}</td>
                    </tr>
                    <tr class="{{ $business->activity === 'servicos' ? 'destaque' : '' }}">
                        <td>Serviços @if($business->activity === 'servicos')<span class="tag">O SEU</span>@endif</td>
                        <td>{{ MeiReference::formatBrl(MeiReference::dasAmountCents('servicos')) }}</td>
                    </tr>
                    <tr class="{{ $business->activity === 'ambos' ? 'destaque' : '' }}">
                        <td>Comércio e serviços @if($business->activity === 'ambos')<span class="tag">O SEU</span>@endif</td>
                        <td>{{ MeiReference::formatBrl(MeiReference::dasAmountCents('ambos')) }}</td>
                    </tr>
                </table>
                <p class="nota">Valores oficiais de {{ MeiReference::DAS_REFERENCE_YEAR }} (salário mínimo de {{ MeiReference::formatBrl(MeiReference::DAS_MINIMUM_WAGE_CENTS) }}). O valor exato da sua guia vem do PGMEI — o Dia 20 não calcula imposto.</p>
            </details>
        </div>

        <div class="card lateral animar d1">
            <h2>Lembretes</h2>
            <p class="sub">Por e-mail, sempre antes do vencimento.</p>

            @php
                $date3d = $effectiveCarbon ? $effectiveCarbon->subDays(3)->format('j').' de '.strtolower(MeiReference::monthName((int) $effectiveCarbon->subDays(3)->format('n'))) : 'dia 17';
                $date0d = $effectiveCarbon ? $effectiveCarbon->format('j').' de '.strtolower(MeiReference::monthName((int) $effectiveCarbon->format('n'))) : 'dia 20';
                $date7d = $effectiveCarbon ? $effectiveCarbon->subDays(7)->format('j').' de '.strtolower(MeiReference::monthName((int) $effectiveCarbon->subDays(7)->format('n'))) : 'dia 13';
            @endphp

            <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                @csrf
                @method('PUT')
                <input type="hidden" name="remind_3d" value="{{ $preferences->remind_3d ? '0' : '1' }}">
                <div class="lembrete">
                    <div>
                        <div class="o-que">3 dias antes</div>
                        <div class="quando">{{ $date3d }}, por e-mail</div>
                    </div>
                    <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_3d ? 'true' : 'false' }}" aria-label="Lembrete 3 dias antes"></button>
                </div>
            </form>

            <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                @csrf
                @method('PUT')
                <input type="hidden" name="remind_on_day" value="{{ $preferences->remind_on_day ? '0' : '1' }}">
                <div class="lembrete">
                    <div>
                        <div class="o-que">No dia do vencimento</div>
                        <div class="quando">{{ $date0d }}, por e-mail</div>
                    </div>
                    <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_on_day ? 'true' : 'false' }}" aria-label="Lembrete no dia do vencimento"></button>
                </div>
            </form>

            <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                @csrf
                @method('PUT')
                <input type="hidden" name="remind_7d" value="{{ $preferences->remind_7d ? '0' : '1' }}">
                <div class="lembrete">
                    <div>
                        <div class="o-que">7 dias antes <span class="muted">(opcional)</span></div>
                        <div class="quando">{{ $date7d }}, por e-mail</div>
                    </div>
                    <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_7d ? 'true' : 'false' }}" aria-label="Lembrete 7 dias antes"></button>
                </div>
            </form>

            <p class="nota">Mude tudo em <a href="{{ route('account.show') }}">Conta → Lembretes</a>.</p>
            <div style="margin-top:18px;">
                <a class="link-mes" href="{{ route('year.show', ['year' => $year]) }}">← Ver o ano todo</a>
            </div>
        </div>
    </div>

    @if ($dasnPresenter)
        @php $dasnFull = $dasnPresenter->status === ObligationStatus::Paid || ($dasnDays !== null && $dasnDays <= 60); @endphp
        @if ($dasnFull)
        <div class="dasn mt-20 animar d2">
            <span class="rot">DASN-SIMEI</span>
            <p>
                Declaração anual (ano-calendário {{ $dasnPresenter->obligation->competence }}): prazo oficial em <b>31 de maio</b>.
                <x-info-popover label="Confirmar o prazo da DASN">
                    {{ MeiReference::dasnConfirmPopover() }}
                </x-info-popover>
            </p>
            <x-stamp :status="$dasnPresenter->status" />
            <a class="link-mes" href="{{ route('dasn.show', ['business' => $business, 'year' => $year]) }}">Abrir DASN →</a>
        </div>
        @else
            <p class="dasn-discreta animar d1">DASN-SIMEI · faltam {{ $dasnDays }} dias · <a href="{{ route('dasn.show', ['business' => $business, 'year' => $year]) }}">Ver o que falta</a></p>
        @endif
    @endif
</div>
@endsection
