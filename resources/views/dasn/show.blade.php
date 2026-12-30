@extends('layouts.app', ['title' => 'DASN-SIMEI '.$year])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;

    $todayFormatted = MeiReference::formatLongDate($now);
    $sent = $payment !== null;
    $hasEmployee = (bool) $preferences->has_employee;
@endphp

<div class="wrap">
    <section class="pagina animar">
        <p class="eyebrow">{{ __('DASN-SIMEI · ano-calendário :year', ['year' => $calendarYear]) }} · <span class="hoje">{{ __('hoje, :date', ['date' => $todayFormatted]) }}</span></p>
        <h1>{{ __('A declaração anual, sem correria.') }}</h1>
        <p class="lead">
            {{ __('Quanto você faturou em :calendar. Prazo oficial: 31 de maio de :year.', ['calendar' => $calendarYear, 'year' => $year]) }}
            <x-info-popover :label="__('Confirmar o prazo da DASN')">
                {{ MeiReference::dasnConfirmPopover() }}
            </x-info-popover>
        </p>
    </section>

    <div class="duas-col">
        <div class="card animar d1">
            <h2>{{ __('Resumo automático de :year', ['year' => $calendarYear]) }}</h2>
            <p class="sub">{{ __('Somado do seu faturamento registrado. Confira antes de enviar.') }}</p>

            <div class="kv">
                <span class="k">{{ __('Receita bruta em :year', ['year' => $calendarYear]) }}</span>
                <span class="v mono">{{ MeiReference::formatBrl($totalRevenue) }}</span>
            </div>
            <div class="kv">
                <span class="k">{{ __('Do teto MEI de :year', ['year' => $calendarYear]) }}</span>
                <span class="v mono">{{ __(':pct% de :limit', ['pct' => $pct, 'limit' => MeiReference::formatBrl($limit)]) }}</span>
            </div>
            <div class="kv">
                <span class="k">{{ __('Teve empregado em :year', ['year' => $calendarYear]) }}</span>
                <span class="v">{{ $hasEmployee ? __('Sim') : __('Não') }}</span>
            </div>
            <div class="kv">
                <span class="k">{{ __('Envio') }}</span>
                <span class="v">
                    @if ($sent)
                        {{ __('Enviada em :date', ['date' => $payment->paid_on?->format('d/m/Y') ?? __('registrado')]) }}
                    @else
                        {{ __('Ainda não enviada') }}
                    @endif
                </span>
            </div>

            <div class="dados-acoes">
                <a class="btn" href="{{ MeiReference::DASN_URL }}" target="_blank" rel="noopener">{{ __('Enviar a DASN no portal oficial ↗') }}</a>
                <a class="btn-mini" href="{{ route('reports.dasn.pdf', ['business' => $business, 'year' => $year]) }}">{{ __('Baixar o resumo (PDF)') }}</a>
                @if (! $sent)
                    <button
                        type="button"
                        class="btn-mini"
                        @click="$dispatch('dia20-pay', {
                            action: '{{ route('payments.store', $business) }}',
                            kind: 'dasn',
                            competence: '{{ $calendarYear }}',
                            label: @js(__('DASN-SIMEI :year (ano-calendário :calendar)', ['year' => $year, 'calendar' => $calendarYear])),
                            paidOn: '{{ $now->toDateString() }}',
                            trigger: $el
                        })"
                    >{{ __('Registrar envio') }}</button>
                @endif
            </div>
            <p class="nota">{{ __('Confira os valores no portal oficial antes de enviar.') }}</p>
        </div>

        <div class="card animar d2">
            <h2>{{ __('O que falta') }}</h2>
            <p class="sub">{{ $sent ? __('Tudo em dia para este ano-calendário.') : __('Dois de três prontos. Falta só o envio.') }}</p>
            <ul class="check">
                <li class="feito">
                    <span class="cx" aria-hidden="true">✓</span>
                    <div>
                        {{ __('Faturamento de :year somado', ['year' => $calendarYear]) }}
                        <small>{{ $totalRevenue <= $limit ? __(':value — dentro do teto de :limit.', ['value' => MeiReference::formatBrl($totalRevenue), 'limit' => MeiReference::formatBrl($limit)]) : __(':value — acima do teto de :limit.', ['value' => MeiReference::formatBrl($totalRevenue), 'limit' => MeiReference::formatBrl($limit)]) }}</small>
                    </div>
                </li>
                <li class="feito">
                    <span class="cx" aria-hidden="true">✓</span>
                    <div>
                        {{ $hasEmployee ? __('Empregado informado nas configurações') : __('Sem empregado em :year', ['year' => $calendarYear]) }}
                        <small>{{ $hasEmployee ? __('Confirme os dados do funcionário ao transmitir.') : __('Nada a declarar sobre funcionário.') }}</small>
                    </div>
                </li>
                <li class="{{ $sent ? 'feito' : 'falta' }}">
                    <span class="cx" aria-hidden="true">{{ $sent ? '✓' : '!' }}</span>
                    <div>
                        <b>{{ $sent ? __('DASN-SIMEI registrada como enviada') : __('Enviar a DASN até 31 de maio') }}</b>
                        <small>{{ __('Depois do prazo, a multa é de 2% ao mês sobre os tributos, no mínimo R$ 50,00.') }}</small>
                    </div>
                </li>
            </ul>
        </div>
    </div>

    <div class="dasn mt-20">
        <span class="rot">{{ __('Também em maio') }}</span>
        <p>{!! __('O <b>Imposto de Renda</b> vence em <b>sexta, 29 de maio de 2026 (23h59)</b> — antes da DASN.') !!}</p>
        <a class="link-mes" href="{{ route('tax.show', ['business' => $business, 'year' => $year]) }}">{{ __('Simular o IRPF →') }}</a>
    </div>

    <section class="secao">
        <div class="card lateral">
            <h2>{{ __('Lembretes da DASN') }}</h2>
            <p class="sub">{{ __('Avisos por e-mail antes do prazo oficial de 31 de maio.') }}</p>

            <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                @csrf
                @method('PUT')
                <input type="hidden" name="remind_dasn" value="{{ $preferences->remind_dasn ? '0' : '1' }}">
                <div class="lembrete">
                    <div>
                        <div class="o-que">{{ __('Avisos da DASN-SIMEI') }}</div>
                        <div class="quando">{{ __('3 dias antes (28 de maio) e no prazo oficial (31 de maio), por e-mail') }}</div>
                    </div>
                    <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_dasn ? 'true' : 'false' }}" aria-label="{{ __('Lembretes da DASN') }}"></button>
                </div>
            </form>

            <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                @csrf
                @method('PUT')
                <input type="hidden" name="remind_7d" value="{{ $preferences->remind_7d ? '0' : '1' }}">
                <div class="lembrete">
                    <div>
                        <div class="o-que">{{ __('7 dias antes') }} <span class="muted">{{ __('(opcional)') }}</span></div>
                        <div class="quando">{{ __('24 de maio, por e-mail') }}</div>
                    </div>
                    <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_7d ? 'true' : 'false' }}" aria-label="{{ __('Lembrete da DASN 7 dias antes') }}"></button>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection
