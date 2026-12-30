@extends('layouts.app', ['title' => __(':month de :year', ['month' => $monthName, 'year' => $year])])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;
    use App\Domain\Obligations\ObligationStatus;

    $todayFormatted = MeiReference::formatLongDate($now);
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
        <p class="eyebrow">{{ __('O mês') }} · DAS-MEI · {{ $business->name }} · <span class="hoje">{{ __('hoje, :date', ['date' => $todayFormatted]) }}</span></p>
    </section>

    <div class="ficha-wrap">
        <div class="card ficha animar">
            <div class="topo-ficha">
                <h1>{{ __(':month de :year', ['month' => $monthName, 'year' => $year]) }}</h1>
                @if ($dasPresenter)
                    <x-stamp :status="$dasPresenter->status" />
                @endif
                <div class="nav-mes">
                    <a href="{{ route('month.show', ['year' => $prevYear, 'month' => $prevMonth]) }}">← {{ $prevMonthName }}<span class="sr-only"> {{ __('(mês anterior)') }}</span></a>
                    <a href="{{ route('month.show', ['year' => $nextYear, 'month' => $nextMonth]) }}">{{ $nextMonthName }} →<span class="sr-only"> {{ __('(próximo mês)') }}</span></a>
                </div>
            </div>

            @if ($dasPresenter && $ob && $effectiveDate)
                <div class="deslocamento">
                    @if ($ob->fallsOnNonBusinessDay)
                        <div class="dia riscado">
                            <span class="num-riscado">{{ $nominalDay }}</span>
                            <small>{{ MeiReference::weekdayName($ob->nominalDueDate) }}, {{ MeiReference::formatDayMonth($ob->nominalDueDate) }}</small>
                        </div>
                        <div class="seta" aria-hidden="true">→</div>
                        <div class="dia util">
                            {{ $effectiveDay }}
                            <small>{{ MeiReference::formatShortDate($effectiveDate) }}</small>
                        </div>
                    @else
                        <div class="dia">
                            {{ $nominalDay }}
                            <small>{{ MeiReference::weekdayName($ob->nominalDueDate) }}, {{ MeiReference::formatLongDate($ob->nominalDueDate) }}</small>
                        </div>
                    @endif
                </div>

                <p class="explica">
                    @if ($ob->fallsOnNonBusinessDay)
                        @php $weekend = in_array((int) $ob->nominalDueDate->format('w'), [0, 6], true); @endphp
                        {!! $weekend
                            ? __('O dia 20 cai num :reason — o vencimento vai para <b>:date</b>.', ['reason' => e(MeiReference::nonBusinessReason($ob->nominalDueDate)), 'date' => e(MeiReference::formatShortDate($effectiveDate))])
                            : __('O dia 20 cai num feriado — o vencimento vai para <b>:date</b>.', ['date' => e(MeiReference::formatShortDate($effectiveDate))]) !!}
                    @else
                        {{ __('O dia 20 cai em dia útil (:weekday). Vence no próprio dia 20.', ['weekday' => MeiReference::weekdayName($ob->nominalDueDate)]) }}
                    @endif
                </p>

                <div class="fatos">
                    <div class="linha">
                        <span class="rot">{{ __('Obrigação') }}</span>
                        <span class="val">{{ __('DAS-MEI') }}</span>
                    </div>
                    <div class="linha">
                        <span class="rot">{{ __('Competência') }}</span>
                        <span class="val">{{ MeiReference::competenceLabel($ob->competence) }}</span>
                    </div>
                    <div class="linha">
                        <span class="rot">{{ __('Guia do mês (:activity)', ['activity' => $activityShort]) }}</span>
                        <span class="val mono">{{ $guideLabel }}</span>
                    </div>
                    <div class="linha">
                        <span class="rot">{{ __('Vence em') }}</span>
                        <span class="val mono">{{ MeiReference::formatShortDate($effectiveDate) }}</span>
                    </div>
                    <div class="linha">
                        <span class="rot">{{ __('Onde pagar') }}</span>
                        <span class="val">
                            {{ __('PGMEI ou app MEI · Pix ou boleto') }}
                            <x-info-popover :label="__('Sobre débito automático do DAS')" :dir="true">
                                {{ __('O MEI pode optar pelo débito automático do DAS no portal do Simples Nacional. A opção deve ser feita até 10 dias antes do vencimento.') }}
                            </x-info-popover>
                        </span>
                    </div>
                </div>

                @if ($dasPresenter->payment)
                    <div class="pago-ok">
                        <span class="check" aria-hidden="true">✓</span>
                        <span>
                            {{ __('Pago em :date', ['date' => $dasPresenter->payment->paid_on?->format('d/m/Y') ?? __('data não informada')]) }}@if ($dasPresenter->payment->amount_cents) · {{ MeiReference::formatBrl($dasPresenter->payment->amount_cents) }}@endif.
                        </span>
                        <details class="exp-menu">
                            <summary aria-label="{{ __('Mais ações do pagamento') }}">…</summary>
                            <div class="exp-pop" role="menu">
                                <button
                                    role="menuitem"
                                    type="button"
                                    @click="$dispatch('dia20-confirm', {
                                        title: @js(__('Desfazer pagamento?')),
                                        message: @js(__('O DAS-MEI de :month de :year voltará a ficar em aberto.', ['month' => $monthName, 'year' => $year])),
                                        confirmLabel: @js(__('Desfazer pagamento')),
                                        cancelLabel: @js(__('Cancelar')),
                                        danger: true,
                                        action: '{{ route('payments.destroy', [$business, $dasPresenter->payment]) }}',
                                        method: 'DELETE',
                                        trigger: $el
                                    })"
                                >{{ __('Desfazer pagamento') }}</button>
                            </div>
                        </details>
                    </div>
                @endif

                @if ($dasPresenter->status === ObligationStatus::Overdue)
                    <p class="nota">
                        <b>{{ __('Atrasado desde :date.', ['date' => MeiReference::formatShortDate($effectiveDate)]) }}</b> {{ __('O PGMEI recalcula multa e juros na guia.') }}
                        <x-info-popover :label="__('Quanto é a multa por atraso')">
                            {{ __('Multa de 0,33% ao dia, limitada a 20%, mais juros. O valor exato já vem calculado na guia do PGMEI.') }}
                        </x-info-popover>
                        <a href="{{ route('installments.show', ['business' => $business]) }}">{{ __('Ver como parcelar') }}</a>
                    </p>
                @endif

                <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:18px;">
                    <a class="btn" href="{{ MeiReference::PGMEI_URL }}" target="_blank" rel="noopener">{{ __('Emitir a guia no PGMEI ↗') }}</a>
                    @if (! $dasPresenter->payment)
                        <button
                            class="btn btn-sec"
                            type="button"
                            @click="$dispatch('dia20-pay', {
                                action: '{{ route('payments.store', $business) }}',
                                kind: '{{ $ob->kind->value }}',
                                competence: '{{ $ob->competence }}',
                                label: @js('DAS-MEI · '.__(':month de :year', ['month' => $monthName, 'year' => $year])),
                                paidOn: '{{ $now->toDateString() }}',
                                trigger: $el
                            })"
                        >{{ __('Marcar como pago') }}</button>
                    @endif
                </div>
            @else
                <div class="vazio">{{ __('Nenhum DAS-MEI previsto para :month de :year (antes da data de abertura do MEI).', ['month' => MeiReference::monthInline($month), 'year' => $year]) }} <a href="{{ route('year.show', ['year' => $year]) }}">{{ __('Ver o ano todo') }}</a></div>
            @endif

            <details style="margin-top:22px;">
                <summary style="font-weight:600; font-size:14.5px; color:var(--accent);">{{ __('Ver os valores da guia em :year', ['year' => MeiReference::DAS_REFERENCE_YEAR]) }}</summary>
                <table class="valores-guia">
                    <tr class="{{ $business->activity === 'comercio_industria' ? 'destaque' : '' }}">
                        <td>{{ __('Comércio / indústria') }} @if($business->activity === 'comercio_industria')<span class="tag">{{ __('O SEU') }}</span>@endif</td>
                        <td>{{ MeiReference::formatBrl(MeiReference::dasAmountCents('comercio_industria')) }}</td>
                    </tr>
                    <tr class="{{ $business->activity === 'servicos' ? 'destaque' : '' }}">
                        <td>{{ __('Serviços') }} @if($business->activity === 'servicos')<span class="tag">{{ __('O SEU') }}</span>@endif</td>
                        <td>{{ MeiReference::formatBrl(MeiReference::dasAmountCents('servicos')) }}</td>
                    </tr>
                    <tr class="{{ $business->activity === 'ambos' ? 'destaque' : '' }}">
                        <td>{{ __('Comércio e serviços') }} @if($business->activity === 'ambos')<span class="tag">{{ __('O SEU') }}</span>@endif</td>
                        <td>{{ MeiReference::formatBrl(MeiReference::dasAmountCents('ambos')) }}</td>
                    </tr>
                </table>
                <p class="nota">{{ __('Valores oficiais de :year (salário mínimo de :wage). O valor exato da sua guia vem do PGMEI — o Dia 20 não calcula imposto.', ['year' => MeiReference::DAS_REFERENCE_YEAR, 'wage' => MeiReference::formatBrl(MeiReference::DAS_MINIMUM_WAGE_CENTS)]) }}</p>
            </details>
        </div>

        <div class="card lateral animar d1">
            <h2>{{ __('Lembretes') }}</h2>
            <p class="sub">{{ __('Por e-mail, sempre antes do vencimento.') }}</p>

            @php
                $date3d = $effectiveCarbon ? MeiReference::formatDayMonth($effectiveCarbon->subDays(3)) : __('dia 17');
                $date0d = $effectiveCarbon ? MeiReference::formatDayMonth($effectiveCarbon) : __('dia 20');
                $date7d = $effectiveCarbon ? MeiReference::formatDayMonth($effectiveCarbon->subDays(7)) : __('dia 13');
            @endphp

            <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                @csrf
                @method('PUT')
                <input type="hidden" name="remind_3d" value="{{ $preferences->remind_3d ? '0' : '1' }}">
                <div class="lembrete">
                    <div>
                        <div class="o-que">{{ __('3 dias antes') }}</div>
                        <div class="quando">{{ __(':date, por e-mail', ['date' => $date3d]) }}</div>
                    </div>
                    <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_3d ? 'true' : 'false' }}" aria-label="{{ __('Lembrete 3 dias antes') }}"></button>
                </div>
            </form>

            <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                @csrf
                @method('PUT')
                <input type="hidden" name="remind_on_day" value="{{ $preferences->remind_on_day ? '0' : '1' }}">
                <div class="lembrete">
                    <div>
                        <div class="o-que">{{ __('No dia do vencimento') }}</div>
                        <div class="quando">{{ __(':date, por e-mail', ['date' => $date0d]) }}</div>
                    </div>
                    <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_on_day ? 'true' : 'false' }}" aria-label="{{ __('Lembrete no dia do vencimento') }}"></button>
                </div>
            </form>

            <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                @csrf
                @method('PUT')
                <input type="hidden" name="remind_7d" value="{{ $preferences->remind_7d ? '0' : '1' }}">
                <div class="lembrete">
                    <div>
                        <div class="o-que">{{ __('7 dias antes') }} <span class="muted">{{ __('(opcional)') }}</span></div>
                        <div class="quando">{{ __(':date, por e-mail', ['date' => $date7d]) }}</div>
                    </div>
                    <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_7d ? 'true' : 'false' }}" aria-label="{{ __('Lembrete 7 dias antes') }}"></button>
                </div>
            </form>

            <p class="nota">{{ __('Mude tudo em') }} <a href="{{ route('preferences.edit', $business) }}">{{ __('Preferências') }}</a>.</p>
            <div style="margin-top:18px;">
                <a class="link-mes" href="{{ route('year.show', ['year' => $year]) }}">{{ __('← Ver o ano todo') }}</a>
            </div>
        </div>
    </div>

    @if ($dasnPresenter)
        @php $dasnFull = $dasnPresenter->status === ObligationStatus::Paid || ($dasnDays !== null && $dasnDays <= 60); @endphp
        @if ($dasnFull)
        <div class="dasn mt-20 animar d2">
            <span class="rot">{{ __('DASN-SIMEI') }}</span>
            <p>
                {!! __('Declaração anual (ano-calendário :year): prazo oficial em <b>31 de maio</b>.', ['year' => e($dasnPresenter->obligation->competence)]) !!}
                <x-info-popover :label="__('Confirmar o prazo da DASN')">
                    {{ MeiReference::dasnConfirmPopover() }}
                </x-info-popover>
            </p>
            <x-stamp :status="$dasnPresenter->status" />
            <a class="link-mes" href="{{ route('dasn.show', ['business' => $business, 'year' => $year]) }}">{{ __('Abrir DASN →') }}</a>
        </div>
        @else
            <p class="dasn-discreta animar d1">{{ __('DASN-SIMEI · faltam :days dias', ['days' => $dasnDays]) }} · <a href="{{ route('dasn.show', ['business' => $business, 'year' => $year]) }}">{{ __('Ver o que falta') }}</a></p>
        @endif
    @endif
</div>
@endsection
