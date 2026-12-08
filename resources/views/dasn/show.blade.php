@extends('layouts.app', ['title' => 'DASN-SIMEI '.$year])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;

    $todayFormatted = $now->format('j').' de '.strtolower(MeiReference::monthName((int) $now->format('n'))).' de '.$now->format('Y');
    $sent = $payment !== null;
    $hasEmployee = (bool) $preferences->has_employee;
@endphp

<div class="wrap">
    <section class="pagina animar">
        <p class="eyebrow">DASN-SIMEI · ano-calendário {{ $calendarYear }} · <span class="hoje">hoje, {{ $todayFormatted }}</span></p>
        <h1>A declaração anual, sem correria.</h1>
        <p class="lead">
            Quanto você faturou em {{ $calendarYear }}. Prazo oficial: 31 de maio de {{ $year }}.
            <x-info-popover label="Confirmar o prazo da DASN">
                {{ MeiReference::dasnConfirmPopover() }}
            </x-info-popover>
        </p>
    </section>

    <div class="duas-col">
        <div class="card animar d1">
            <h2>Resumo automático de {{ $calendarYear }}</h2>
            <p class="sub">Somado do seu faturamento registrado. Confira antes de enviar.</p>

            <div class="kv">
                <span class="k">Receita bruta em {{ $calendarYear }}</span>
                <span class="v mono">{{ MeiReference::formatBrl($totalRevenue) }}</span>
            </div>
            <div class="kv">
                <span class="k">Do teto MEI de {{ $calendarYear }}</span>
                <span class="v mono">{{ $pct }}% de {{ MeiReference::formatBrl($limit) }}</span>
            </div>
            <div class="kv">
                <span class="k">Teve empregado em {{ $calendarYear }}</span>
                <span class="v">{{ $hasEmployee ? 'Sim' : 'Não' }}</span>
            </div>
            <div class="kv">
                <span class="k">Envio</span>
                <span class="v">
                    @if ($sent)
                        Enviada em {{ $payment->paid_on?->format('d/m/Y') ?? 'registrado' }}
                    @else
                        Ainda não enviada
                    @endif
                </span>
            </div>

            <div class="dados-acoes">
                <a class="btn" href="{{ MeiReference::DASN_URL }}" target="_blank" rel="noopener">Enviar a DASN no portal oficial ↗</a>
                <a class="btn-mini" href="{{ route('reports.dasn.pdf', ['business' => $business, 'year' => $year]) }}">Baixar o resumo (PDF)</a>
                @if (! $sent)
                    <button
                        type="button"
                        class="btn-mini"
                        @click="$dispatch('dia20-pay', {
                            action: '{{ route('payments.store', $business) }}',
                            kind: 'dasn',
                            competence: '{{ $calendarYear }}',
                            label: 'DASN-SIMEI {{ $year }} (ano-calendário {{ $calendarYear }})',
                            paidOn: '{{ $now->toDateString() }}',
                            trigger: $el
                        })"
                    >Registrar envio</button>
                @endif
            </div>
            <p class="nota">Confira os valores no portal oficial antes de enviar.</p>
        </div>

        <div class="card animar d2">
            <h2>O que falta</h2>
            <p class="sub">{{ $sent ? 'Tudo em dia para este ano-calendário.' : 'Dois de três prontos. Falta só o envio.' }}</p>
            <ul class="check">
                <li class="feito">
                    <span class="cx" aria-hidden="true">✓</span>
                    <div>
                        Faturamento de {{ $calendarYear }} somado
                        <small>{{ MeiReference::formatBrl($totalRevenue) }} — {{ $totalRevenue <= $limit ? 'dentro do teto' : 'acima do teto' }} de {{ MeiReference::formatBrl($limit) }}.</small>
                    </div>
                </li>
                <li class="feito">
                    <span class="cx" aria-hidden="true">✓</span>
                    <div>
                        {{ $hasEmployee ? 'Empregado informado nas configurações' : 'Sem empregado em '.$calendarYear }}
                        <small>{{ $hasEmployee ? 'Confirme os dados do funcionário ao transmitir.' : 'Nada a declarar sobre funcionário.' }}</small>
                    </div>
                </li>
                <li class="{{ $sent ? 'feito' : 'falta' }}">
                    <span class="cx" aria-hidden="true">{{ $sent ? '✓' : '!' }}</span>
                    <div>
                        <b>{{ $sent ? 'DASN-SIMEI registrada como enviada' : 'Enviar a DASN até 31 de maio' }}</b>
                        <small>Depois do prazo, a multa é de 2% ao mês sobre os tributos, no mínimo R$ 50,00.</small>
                    </div>
                </li>
            </ul>
        </div>
    </div>

    <div class="dasn mt-20">
        <span class="rot">Também em maio</span>
        <p>O <b>Imposto de Renda</b> vence em <b>sexta, 29 de maio de 2026 (23h59)</b> — antes da DASN.</p>
        <a class="link-mes" href="{{ route('tax.show', ['business' => $business, 'year' => $year]) }}">Simular o IRPF →</a>
    </div>

    <section class="secao">
        <div class="card lateral">
            <h2>Lembretes da DASN</h2>
            <p class="sub">Avisos por e-mail antes do prazo oficial de 31 de maio.</p>

            <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                @csrf
                @method('PUT')
                <input type="hidden" name="remind_dasn" value="{{ $preferences->remind_dasn ? '0' : '1' }}">
                <div class="lembrete">
                    <div>
                        <div class="o-que">Avisos da DASN-SIMEI</div>
                        <div class="quando">3 dias antes (28 de maio) e no prazo oficial (31 de maio), por e-mail</div>
                    </div>
                    <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_dasn ? 'true' : 'false' }}" aria-label="Lembretes da DASN"></button>
                </div>
            </form>

            <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                @csrf
                @method('PUT')
                <input type="hidden" name="remind_7d" value="{{ $preferences->remind_7d ? '0' : '1' }}">
                <div class="lembrete">
                    <div>
                        <div class="o-que">7 dias antes <span class="muted">(opcional)</span></div>
                        <div class="quando">24 de maio, por e-mail</div>
                    </div>
                    <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_7d ? 'true' : 'false' }}" aria-label="Lembrete da DASN 7 dias antes"></button>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection
