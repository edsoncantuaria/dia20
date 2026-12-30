@extends('layouts.app', ['title' => __('Imposto de Renda do MEI')])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;

    $todayFormatted = MeiReference::formatLongDate($now);
    $initFatStr = number_format($grossRevenueCents / 100, 2, ',', '.');
    $initDespStr = number_format($expensesCents / 100, 2, ',', '.');
@endphp

<div class="wrap" x-data="irpfSimulator('{{ $initFatStr }}', '{{ $initDespStr }}', '{{ $defaultActivity }}')">
    <section class="pagina animar">
        <p class="eyebrow">{{ __('Imposto de Renda · ano-calendário :calendar · declaração :year', ['calendar' => $calendarYear, 'year' => $year]) }} · <span class="hoje">{{ __('hoje, :date', ['date' => $todayFormatted]) }}</span></p>
        <h1>{{ __('O MEI também declara IRPF.') }}</h1>
        <p class="lead">
            {{ __('O DAS é da empresa. O Imposto de Renda é seu, pessoa física — e parte do faturamento entra isenta.') }}
            <x-info-popover :label="__('DASN e IRPF são coisas diferentes')">
                {{ __('A DASN é a declaração da empresa (CNPJ): quanto o MEI faturou no ano. O IRPF é a sua declaração como pessoa física (CPF): quanto você ganhou no ano, incluindo o lucro do MEI. São duas obrigações diferentes, com prazos diferentes, no mesmo mês de maio.') }}
            </x-info-popover>
        </p>
    </section>

    <div class="duas-col">
        <div class="card animar d1">
            <h2>{{ __('Quanto do faturamento é isento?') }}</h2>
            <p class="sub">{{ __('Simulação com os seus números de :year. Edite e veja na hora.', ['year' => $calendarYear]) }}</p>

            <div class="campo">
                <label for="ir-faturamento">{{ __('Faturamento bruto em :year', ['year' => $calendarYear]) }}</label>
                <input id="ir-faturamento" inputmode="decimal" x-model="faturamentoInput" @blur="formatInput('faturamentoInput')" aria-describedby="ir-nota-exemplo">
            </div>

            <div class="campo">
                <label for="ir-despesas">{{ __('Despesas comprovadas em :year', ['year' => $calendarYear]) }}</label>
                <input id="ir-despesas" inputmode="decimal" x-model="despesasInput" @blur="formatInput('despesasInput')" aria-describedby="ir-nota-exemplo">
            </div>

            <div class="campo">
                <span id="ir-atv-rot" style="display:block;font-weight:600;font-size:14.5px;margin-bottom:7px;">{{ __('Atividade') }}</span>
                <div class="filtro" role="group" aria-labelledby="ir-atv-rot">
                    <button type="button" :aria-pressed="atividade === 'servicos' ? 'true' : 'false'" @click="atividade = 'servicos'">{{ __('Serviços · 32% isento') }}</button>
                    <button type="button" :aria-pressed="atividade === 'comercio' ? 'true' : 'false'" @click="atividade = 'comercio'">{{ __('Comércio · 8% isento') }}</button>
                    <button type="button" :aria-pressed="atividade === 'transporte' ? 'true' : 'false'" @click="atividade = 'transporte'">{{ __('Transporte · 16% isento') }}</button>
                </div>
            </div>

            <div class="ir-resultado">
                <div class="kv">
                    <span class="k">{{ __('Lucro evidenciado') }}<small>{{ __('Faturamento menos despesas') }}</small></span>
                    <span class="v mono" x-text="brl(lucro)">R$ 0,00</span>
                </div>
                <div class="kv">
                    <span class="k">{{ __('Parcela isenta') }}<small x-text="percRot">{{ __('32% do faturamento (serviços)') }}</small></span>
                    <span class="v mono" x-text="brl(isenta)">R$ 0,00</span>
                </div>
                <div class="kv">
                    <span class="k">{{ __('Rendimento tributável') }}<small>{{ __('Lucro menos parcela isenta') }}</small></span>
                    <span class="v mono" x-text="brl(tributavel)">R$ 0,00</span>
                </div>
            </div>

            <p class="veredito" :class="{ 'acima': acima }">
                <b x-text="vereditoTitulo"></b><span x-text="vereditoTexto"></span>
            </p>

            <p class="nota" id="ir-nota-exemplo">
                <span class="tag-exemplo">{{ __('Exemplo') }}</span>
                {{ __('Simulação educativa — não é cálculo oficial. O limite de obrigatoriedade em 2026 é de R$ 35.584,00 em rendimentos tributáveis.') }}
                <x-info-popover :label="__('Sobre o limite de obrigatoriedade')">
                    {{ __('O limite de rendimentos tributáveis para declarar o IRPF 2026 é R$ 35.584,00 (era R$ 33.888,00 em 2025). Também obriga a declarar quem teve mais de R$ 200.000,00 em rendimentos isentos. Vale a soma de todas as suas rendas da pessoa física, não só a do MEI — confirme com um contador.') }}
                </x-info-popover>
            </p>
        </div>

        <div class="card animar d2">
            <h2>{{ __('Maio tem dois prazos') }}</h2>
            <p class="sub">{{ __('Duas declarações, duas datas. Não confunda.') }}</p>

            <div class="kv">
                <span class="k">{{ __('IRPF 2026') }}<small>{{ __('Você, pessoa física') }}</small></span>
                <span class="v mono">{{ __('sex, 29 mai · 23h59') }}</span>
            </div>
            <div class="kv">
                <span class="k">{{ __('DASN-SIMEI') }}<small>{{ __('A empresa, CNPJ') }}</small></span>
                <span class="v mono">
                    {{ __('31 mai') }}
                    <x-info-popover :label="__('Confirmar o prazo da DASN')" :dir="true">
                        {{ MeiReference::dasnConfirmPopover() }}
                    </x-info-popover>
                </span>
            </div>

            <p class="nota">{{ __('O IRPF vence no último dia útil de maio: sexta, 29 de maio de 2026 (23h59). A multa por atraso no IRPF é de, no mínimo, R$ 165,74.') }}</p>

            <div class="dados-acoes">
                <a class="btn" href="{{ MeiReference::RECEITA_IRPF_URL }}" target="_blank" rel="noopener">{{ __('Baixar o programa IRPF 2026 ↗') }}</a>
                <a class="btn-mini" href="{{ route('dasn.show', ['business' => $business, 'year' => $year]) }}">{{ __('Ver a DASN →') }}</a>
            </div>

            <p class="nota">
                {{ __('O programa é gratuito, no site da Receita Federal (gov.br/receitafederal).') }}
                <x-info-popover :label="__('Sobre o programa da Receita')">
                    {{ __('O programa IRPF 2026 e o app Meu Imposto de Renda são os canais oficiais para preencher e enviar a declaração. O Dia 20 não envia nada para a Receita — ele só mostra os seus números.') }}
                </x-info-popover>
            </p>
        </div>
    </div>

    <section class="secao">
        <div class="card lateral">
            <h2>{{ __('O que separar para declarar') }}</h2>
            <p class="sub">{{ __('Deixe tudo numa pasta antes de abrir o programa.') }}</p>
            <ul class="check">
                <li class="falta">
                    <span class="cx" aria-hidden="true">!</span>
                    <div>
                        <b>{{ __('Faturamento do MEI em :year', ['year' => $calendarYear]) }}</b>
                        <small>{{ __(':value — já somado no Dia 20, na página da DASN.', ['value' => MeiReference::formatBrl($grossRevenueCents)]) }}</small>
                    </div>
                </li>
                <li class="falta">
                    <span class="cx" aria-hidden="true">!</span>
                    <div>
                        <b>{{ __('Informes de rendimentos') }}</b>
                        <small>{{ __('Banco, outras fontes de renda e, se houver, salário ou aposentadoria.') }}</small>
                    </div>
                </li>
                <li class="falta">
                    <span class="cx" aria-hidden="true">!</span>
                    <div>
                        <b>{{ __('Despesas dedutíveis') }}</b>
                        <small>{{ __('Saúde, educação e previdência privada — só com comprovante.') }}</small>
                    </div>
                </li>
                <li class="falta">
                    <span class="cx" aria-hidden="true">!</span>
                    <div>
                        <b>{{ __('Dependentes') }}</b>
                        <small>{{ __('CPF e data de nascimento de cada um.') }}</small>
                    </div>
                </li>
            </ul>
            <p class="nota">
                {{ __('Na declaração, a parcela isenta vai em “Rendimentos Isentos e Não Tributáveis” e a tributável em “Rendimentos Tributáveis Recebidos de PJ”.') }}
                <x-info-popover :label="__('Onde informar cada parcela')">
                    {{ __('Essas são as fichas do programa da Receita para o lucro do MEI. Se você tem pró-labore, ele entra como rendimento tributável à parte. Na dúvida, confirme com um contador antes de enviar.') }}
                </x-info-popover>
            </p>
        </div>
    </section>
</div>
@endsection
