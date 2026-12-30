@extends('layouts.app', ['title' => __('Parcelamento do DAS')])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;

    $todayFormatted = MeiReference::formatLongDate($now);
    $overdueCount = count($overdueItems);
    $defaultInstallments = $plan->canInstall() ? $plan->maxInstallments : 1;
    $activityShort = MeiReference::activityShortLabel($business->activity);
@endphp

<div class="wrap" @if ($plan->canInstall()) x-data="installmentSimulator({{ $totalCents }}, {{ $plan->maxInstallments }}, {{ $defaultInstallments }})" @endif>
    <section class="pagina animar">
        <p class="eyebrow">{{ __('Parcelamento') }} · DAS-MEI · {{ $business->name }} · <span class="hoje">{{ __('hoje, :date', ['date' => $todayFormatted]) }}</span></p>
        <h1>{{ __('Parcelamento de DAS em atraso.') }}</h1>
        <p class="lead">
            {{ __('Veja as guias vencidas, simule o número de parcelas e siga para o portal oficial.') }}
            <x-info-popover :label="__('Sobre o parcelamento do DAS-MEI')">
                {{ __('Apenas guias do DAS em atraso e já declaradas na DASN podem ser parceladas. A guia do mês corrente tem valor fixo e não tem parcelamento.') }}
            </x-info-popover>
        </p>
    </section>

    @if ($overdueCount === 0)
        <div class="card animar d1">
            <div class="vazio">
                <p style="color:var(--ink); font-weight:600; font-size:17px; margin-bottom:6px;">{{ __('Nenhum DAS atrasado registrado.') }}</p>
                <p>{{ __('Todas as guias vencidas desde :year estão marcadas como pagas no Dia 20.', ['year' => $business->opened_at->format('Y')]) }}</p>
                <div class="dados-acoes" style="justify-content:center; margin-top:20px;">
                    <a class="btn" href="{{ route('year.show', ['year' => $currentYear]) }}">{{ __('Ver o ano :year', ['year' => $currentYear]) }}</a>
                    <a class="btn btn-sec" href="{{ MeiReference::PARCELAMENTO_GOV_URL }}" target="_blank" rel="noopener">{{ __('Portal oficial de parcelamento ↗') }}</a>
                </div>
            </div>
        </div>
    @else
        <div class="sim-grid">
            <div class="card animar d1">
                <h2 style="font-size:16px; margin-bottom:4px;">{{ __('Guias em atraso') }}</h2>
                <p class="muted" style="font-size:14px; margin-bottom:16px;">
                    {{ $overdueCount }} {{ $overdueCount === 1 ? __('guia sem pagamento') : __('guias sem pagamento') }} · {{ __('valor nominal da guia atual (:activity) em todos os meses', ['activity' => $activityShort]) }}
                </p>

                @foreach ($overdueItems as $item)
                    <div class="linha">
                        <div>
                            <div class="o-que">
                                <a href="{{ route('month.show', ['year' => $item['due_year'], 'month' => $item['due_month']]) }}" style="color:var(--ink);">
                                    {{ ucfirst($item['competence_label']) }}
                                </a>
                            </div>
                            <div class="detalhe">{{ __('Venceu em :date', ['date' => $item['effective_due_label']]) }}</div>
                        </div>
                        <div class="lado">
                            <div class="data">{{ MeiReference::formatBrl($item['amount_cents']) }}</div>
                        </div>
                    </div>
                @endforeach

                <div class="kv" style="margin-top:14px; padding-top:14px; border-top:1px solid var(--line);">
                    <span class="k">{{ __('Total nominal') }} ({{ $overdueCount }} {{ $overdueCount === 1 ? __('guia') : __('guias') }})</span>
                    <span class="v mono">{{ MeiReference::formatBrl($totalCents) }}</span>
                </div>
            </div>

            <div class="card sim-resultado animar d2">
                @if ($plan->canInstall())
                    <p class="eyebrow" style="margin-bottom:14px;">{{ __('Parcela estimada') }}</p>
                    <div class="valor-parc">
                        <span x-text="brlCents(parcelaCents)">{{ MeiReference::formatBrl($plan->installmentFor($defaultInstallments)) }}</span> <small>{{ __('/mês') }}</small>
                    </div>

                    <div class="campo" style="margin-top:20px;">
                        <label for="parc-numero">{{ __('Em quantas parcelas? (até :maxx)', ['max' => $plan->maxInstallments]) }}</label>
                        <x-combobox id="parc-numero" :label="__('Em quantas parcelas?')" model="parcelas" :value="$defaultInstallments" :options="collect($plan->options())->mapWithKeys(fn ($amountCents, $n) => [$n => __(':nx de :value', ['n' => $n, 'value' => MeiReference::formatBrl($amountCents)])])->all()" />
                    </div>

                    <div class="kv">
                        <span class="k">{{ __('Parcelas') }}</span>
                        <span class="v" x-text="parcelas + 'x'">{{ $defaultInstallments }}x</span>
                    </div>
                    <div class="kv">
                        <span class="k">{{ __('Total nominal') }}</span>
                        <span class="v mono">{{ MeiReference::formatBrl($totalCents) }}</span>
                    </div>
                    <div class="kv">
                        <span class="k">{{ __('Parcela mínima oficial') }}</span>
                        <span class="v mono">R$ 50,00</span>
                    </div>

                    <p class="nota">
                        <span class="tag-exemplo">{{ __('Estimativa') }}</span>
                        {{ __('Valores nominais das guias. O portal oficial recalcula com multa e juros — o valor exato vem de lá.') }}
                        <x-info-popover :label="__('Sobre multa e juros no parcelamento')">
                            {{ __('Atrasos têm multa de 0,33% ao dia (limitada a 20%) mais juros (Selic acumulada + 1% no mês do pagamento). O Dia 20 não calcula imposto: o valor consolidado oficial só aparece no portal da Receita Federal.') }}
                        </x-info-popover>
                    </p>
                @else
                    <p class="eyebrow" style="margin-bottom:14px;">{{ __('Abaixo do mínimo') }}</p>
                    <h2 style="font-size:18px; margin-bottom:10px;">{{ __('Não dá para parcelar esse total.') }}</h2>
                    <p class="muted" style="font-size:15px;">
                        {{ __('O total nominal é :value, abaixo da parcela mínima oficial de R$ 50,00. Pague à vista emitindo a guia atualizada no PGMEI.', ['value' => MeiReference::formatBrl($totalCents)]) }}
                    </p>
                @endif

                <div class="dados-acoes">
                    <a class="btn" href="{{ MeiReference::PARCELAMENTO_GOV_URL }}" target="_blank" rel="noopener">{{ __('Pedir no portal oficial ↗') }}</a>
                    <a class="btn btn-sec" href="{{ MeiReference::PGMEI_URL }}" target="_blank" rel="noopener">{{ __('Emitir guia no PGMEI ↗') }}</a>
                </div>
            </div>
        </div>
    @endif

    <section class="secao">
        <div class="duas-col">
            <div class="card animar d1">
                <h2 style="font-size:16px; margin-bottom:4px;">{{ __('Regras oficiais') }}</h2>
                <p class="muted" style="font-size:14px; margin-bottom:12px;">{{ __('IN RFB nº 1.508/2014 · acesso com conta gov.br Prata ou Ouro.') }}</p>

                <div class="kv">
                    <span class="k">{{ __('Limite de parcelas') }}</span>
                    <span class="v">
                        {{ __('Até 60x · mínimo R$ 50,00') }}
                        <x-info-popover :label="__('Sobre limite e parcela mínima')" :dir="true">
                            {{ __('Você escolhe o número de parcelas respeitando o máximo de 60 e o valor mínimo de R$ 50,00 por parcela.') }}
                        </x-info-popover>
                    </span>
                </div>
                <div class="kv">
                    <span class="k">{{ __('Aprovação do pedido') }}</span>
                    <span class="v">
                        {{ __('Pagar a 1ª parcela') }}
                        <x-info-popover :label="__('Sobre a primeira parcela')" :dir="true">
                            {{ __('O parcelamento só passa a valer depois do pagamento da 1ª parcela até o vencimento. Sem esse pagamento, o pedido não tem efeito.') }}
                        </x-info-popover>
                    </span>
                </div>
                <div class="kv">
                    <span class="k">{{ __('Rescisão') }}</span>
                    <span class="v">
                        {{ __('3 parcelas em falta') }}
                        <x-info-popover :label="__('Sobre rescisão do parcelamento')" :dir="true">
                            {{ __('O acordo é cancelado se faltarem 3 parcelas (seguidas ou não) ou se a última parcela não for paga.') }}
                        </x-info-popover>
                    </span>
                </div>
                <div class="kv">
                    <span class="k">{{ __('Negociações por ano') }}</span>
                    <span class="v">
                        {{ __('1 por ano-calendário') }}
                        <x-info-popover :label="__('Sobre limite anual e confissão')" :dir="true">
                            {{ __('Só é possível fazer uma negociação de parcelamento por ano-calendário. O pedido é confissão irretratável da dívida.') }}
                        </x-info-popover>
                    </span>
                </div>
                <div class="kv">
                    <span class="k">{{ __('Já em Dívida Ativa?') }}</span>
                    <span class="v">
                        <a href="{{ MeiReference::REGULARIZE_URL }}" target="_blank" rel="noopener">{{ __('Regularize (PGFN) ↗') }}</a>
                        <x-info-popover :label="__('Sobre Dívida Ativa da União')" :dir="true">
                            {{ __('Enquanto os débitos não estiverem inscritos em Dívida Ativa da União, o parcelamento é na Receita Federal. Depois da inscrição, o parcelamento é no portal Regularize da PGFN, que pode ter modalidades com condições próprias — confira no portal.') }}
                        </x-info-popover>
                    </span>
                </div>
            </div>

            <div class="card animar d2">
                <h2 style="font-size:16px; margin-bottom:4px;">{{ __('Declaração anual (DASN)') }}</h2>
                <p class="muted" style="font-size:14px; margin-bottom:12px;">{{ __('Só entram no parcelamento os débitos declarados via DASN.') }}</p>

                @if (count($dasnStatusByYear) === 0)
                    <p class="muted" style="font-size:15px;">{{ __('Quando houver DAS em atraso, esta página mostra se a DASN de cada ano está registrada como enviada no app.') }}</p>
                @else
                    <ul class="check">
                        @foreach ($dasnStatusByYear as $dasnInfo)
                            <li class="{{ $dasnInfo['sent'] ? 'feito' : 'falta' }}">
                                <span class="cx" aria-hidden="true">{{ $dasnInfo['sent'] ? '✓' : '!' }}</span>
                                <div>
                                    @if ($dasnInfo['sent'])
                                        <b>{{ __('DASN :year registrada como enviada', ['year' => $dasnInfo['year']]) }}</b>
                                        <small>{{ __('Registrada em :date.', ['date' => $dasnInfo['paid_on'] ?? __('data não informada')]) }}</small>
                                    @elseif ($dasnInfo['is_current_year'])
                                        <b>{{ __('DASN :year ainda não entregue', ['year' => $dasnInfo['year']]) }}</b>
                                        <small>{{ __('A declaração do ano-calendário :year é entregue em :due. Enquanto não for entregue, o portal pode não listar esses débitos.', ['year' => $dasnInfo['year'], 'due' => $dasnInfo['dasn_due_year']]) }}</small>
                                    @else
                                        <b>{{ __('DASN :year ainda não registrada no app', ['year' => $dasnInfo['year']]) }}</b>
                                        <small>
                                            {{ __('Se a DASN de :year não foi entregue, o portal pode não listar os débitos desse ano.', ['year' => $dasnInfo['year']]) }}
                                            <a href="{{ route('dasn.show', ['business' => $business, 'year' => $dasnInfo['dasn_due_year']]) }}">{{ __('Ver DASN :year →', ['year' => $dasnInfo['dasn_due_year']]) }}</a>
                                        </small>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <p class="nota">
                    {{ __('Se o débito já tiver sido inscrito em Dívida Ativa da União, confira as condições diretamente no') }} <a href="{{ MeiReference::REGULARIZE_URL }}" target="_blank" rel="noopener">{{ __('portal Regularize ↗') }}</a>.
                </p>
            </div>
        </div>
    </section>
</div>
@endsection
