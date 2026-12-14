@extends('layouts.app', ['title' => 'O próximo vencimento do MEI, sem susto'])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;

    $authUser = auth()->user();
    $authBusiness = $authUser?->businesses()->first();
    $dueDay = (int) $effectiveDue->format('j');
    $dueMonthName = strtolower(MeiReference::monthName((int) $effectiveDue->format('n')));
    $dueWeekday = MeiReference::weekdayName($effectiveDue);
    $todayFormatted = $now->format('j').' de '.strtolower(MeiReference::monthName((int) $now->format('n'))).' de '.$now->format('Y');
    $dasnRoute = $authBusiness ? route('dasn.show', ['business' => $authBusiness, 'year' => $year]) : route('register');
    $taxRoute = $authBusiness ? route('tax.show', ['business' => $authBusiness, 'year' => $year]) : route('register');
    $revenueRoute = $authBusiness ? route('revenues.index', ['business' => $authBusiness, 'year' => $year]) : route('register');
    $yearRoute = $authBusiness ? route('year.show', ['year' => $year]) : route('register');
    $monthRoute = $authBusiness ? route('month.show', ['year' => (int) $effectiveDue->format('Y'), 'month' => (int) $effectiveDue->format('n')]) : route('register');
@endphp

<section class="poster animar">
    <div class="wrap">
        <p class="eyebrow">DAS-MEI · todo mês tem um dia: <span class="hoje">o 20</span></p>
        <div class="poster-grid">
            <div>
                <div class="poster-num" aria-hidden="true">20</div>
                <h1 class="poster-nome">
                    O dia do DAS-MEI
                    <small>Um ano, doze vencimentos, uma régua.</small>
                </h1>
            </div>
            <div class="poster-prox">
                <p class="rot">Próximo vencimento · hoje, {{ $todayFormatted }}</p>
                <p class="mes">{{ $dueMonthName }} de {{ $year }}</p>
                <p class="vai">
                    @if ($nextDas && $nextDas->fallsOnNonBusinessDay)
                        O dia 20 cai {{ strtolower(\App\Domain\Obligations\MeiReference::weekdayName($nextDas->nominalDueDate)) }} — a guia vence
                        <b>{{ \App\Domain\Obligations\MeiReference::formatShortDate($effectiveDue) }}</b>.
                    @else
                        Vence <b>{{ strtolower($dueWeekday) }}, {{ $dueDay }} de {{ $dueMonthName }}</b>.
                    @endif
                    <span class="contagem">
                        {{ $daysUntil === 0 ? 'vence hoje.' : 'Faltam '.$daysUntil.' '.($daysUntil === 1 ? 'dia' : 'dias').'.' }}
                    </span>
                </p>
                <div class="poster-acoes">
                    @if ($authBusiness)
                        <a class="btn-poster" href="{{ $monthRoute }}">Registrar pagamento →</a>
                        <a class="btn-poster-sec" href="{{ $yearRoute }}">Ver o ano</a>
                    @else
                        <a class="btn-poster" href="{{ route('register') }}">Criar conta grátis →</a>
                        <a class="btn-poster-sec" href="{{ route('login') }}">Entrar</a>
                    @endif
                </div>
            </div>
        </div>

        <div class="regua-demo" x-data="reguaDemo(@js($reguaMonths), @js($reguaIndex))">
            <div class="regua-head">
                <h2>A régua do ano de {{ $year }}</h2>
            </div>
            <p class="sub">Clique num mês: o selo 20 desliza até ele.</p>
            <div class="regua-scroll">
                <div class="regua-track">
                    @foreach ($reguaMonths as $i => $m)
                        <button
                            type="button"
                            class="regua-cel {{ $m['status'] === 'pago' ? 'pago-ej' : '' }}"
                            :aria-pressed="sel === {{ $i }} ? 'true' : 'false'"
                            @click="pick({{ $i }})"
                        >{{ $m['curto'] }}</button>
                    @endforeach
                    <span class="regua-carro" :style="carro" aria-hidden="true"><span class="regua-selo20">20</span></span>
                </div>
            </div>
            <div class="regua-det" aria-live="polite">
                <p class="det-mes" x-text="atual.nome"></p>
                <p class="det-datas">
                    <span>dia 20 cai <b x-text="atual.cai"></b></span>
                    <template x-if="atual.desloca">
                        <span> · guia vence <b class="avanca" x-text="atual.vence"></b></span>
                    </template>
                    <template x-if="!atual.desloca">
                        <span> · vence no próprio dia</span>
                    </template>
                </p>
                <div class="det-selo">
                    <span class="selo st-pago" x-show="atual.status === 'pago'"><span class="ponto" aria-hidden="true"></span>Pago</span>
                    <span class="selo st-vencendo" x-show="atual.status === 'proximo'"><span class="ponto" aria-hidden="true"></span>Próximo</span>
                    <span class="selo st-aberto" x-show="atual.status === 'aberto'"><span class="ponto" aria-hidden="true"></span>Em aberto</span>
                    <span class="det-exemplo">Exemplo</span>
                </div>
            </div>
            <p class="regua-nota">Situações de exemplo — a régua do ano real fica no app.</p>
        </div>
    </div>
</section>

<section class="secao wrap animar d1">
    <h2>O que vence agora</h2>
    <p class="sub">Só o que está na sua frente. O resto do ano está na régua acima.</p>
    <div class="card card-regua">
        <div class="linha">
            <div>
                <div class="o-que">DAS-MEI de {{ $dueMonthName }}</div>
                <div class="detalhe">Guia de {{ $guideLabel }} (serviços) · pague por Pix ou boleto no PGMEI</div>
            </div>
            <div class="lado">
                <div class="data">
                    {{ MeiReference::formatShortDate($effectiveDue) }}
                    <small>{{ $daysUntil === 0 ? 'vence hoje' : 'vence em '.$daysUntil.' '.($daysUntil === 1 ? 'dia' : 'dias') }}</small>
                </div>
            </div>
            <span class="selo st-vencendo"><span class="ponto" aria-hidden="true"></span>{{ $daysUntil <= 7 ? 'Vence em '.$daysUntil.' dias' : 'Próximo' }}</span>
        </div>

        <div class="linha">
            <div>
                <div class="o-que">Imposto de Renda {{ $year }}</div>
                <div class="detalhe">Prazo: sexta, 29 de maio de 2026 (23h59) · parte do faturamento é isenta</div>
            </div>
            <div class="lado">
                <div class="data">sex, 29 mai<small>último dia útil</small></div>
            </div>
            <a class="link-mes" href="{{ $taxRoute }}">Simular →</a>
        </div>

        <div class="linha">
            <div>
                <div class="o-que">
                    DASN-SIMEI {{ $year }}
                    <x-info-popover label="Confirmar o prazo da DASN">
                        {{ MeiReference::dasnConfirmPopover() }}
                    </x-info-popover>
                </div>
                <div class="detalhe">Declaração anual · prazo oficial em 31 de maio</div>
            </div>
            <div class="lado">
                <div class="data">31 mai<small>prazo oficial</small></div>
            </div>
            <a class="link-mes" href="{{ $dasnRoute }}">Ver o que falta →</a>
        </div>

        <div class="linha">
            <div>
                <div class="o-que">Abril está atrasado (exemplo)</div>
                <div class="detalhe">O PGMEI recalcula multa e juros na guia quando passa do dia 20.</div>
            </div>
            <div class="lado">
                <div class="data">seg, 20 abr<small>exemplo de atraso</small></div>
            </div>
            <span class="selo st-atrasado"><span class="ponto" aria-hidden="true"></span>Atrasado</span>
        </div>
    </div>
</section>

<section class="secao wrap animar d2">
    <div class="duas-col">
        <div class="card teto">
            <h2>
                Quanto falta pro teto
                <x-info-popover label="Sobre os alertas do teto">
                    Em 80% do teto o Dia 20 avisa. Em 100% é hora de falar com um contador. Em 2027 o teto sobe para R$ 110.000 (LC 238/2026).
                </x-info-popover>
            </h2>
            <div class="numeros" style="margin-top:14px;">
                <span class="total">R$ 58.400</span>
                <span class="de">de R$ 81.000</span>
                <span class="pct">72%</span>
            </div>
            <div class="barra-wrap">
                <div class="barra"><i style="width:60%;"></i></div>
                <div class="marca m80"></div>
                <div class="marca m100"></div>
            </div>
            <p class="falta">Faltam <b>R$ 22.600</b> até o teto. Média mensal: R$ 4.866,67.</p>
            <div class="ver">
                <a class="link-mes" href="{{ $revenueRoute }}">Ver faturamento →</a>
            </div>
        </div>

        <div class="card">
            <div class="score">
                <div class="num">860<small>/1000</small></div>
                <div class="txt">
                    <b>Sua organização está boa.</b>
                    <p>Score de organização do MEI: quanto mais em dia, maior o número.</p>
                </div>
                <details>
                    <summary>O que falta para chegar a 1000</summary>
                    <ul class="falta-lista">
                        <li>Abril atrasado — pague e registre o DAS de abril <span class="pts">−80</span></li>
                        <li>Relatório mensal do mês pendente <span class="pts">−60</span></li>
                    </ul>
                </details>
            </div>
        </div>
    </div>
</section>

<section class="secao wrap">
    <h2>Como funciona</h2>
    <p class="sub">Três passos, sem jargão.</p>
    <ol class="lista-editorial">
        <li>
            <div class="n" aria-hidden="true">1</div>
            <div>
                <h3>O DAS vence dia 20</h3>
                <p>Todo mês. Se o dia 20 não for dia útil, vai para o próximo dia útil.</p>
            </div>
        </li>
        <li>
            <div class="n" aria-hidden="true">2</div>
            <div>
                <h3>Você emite a guia no PGMEI</h3>
                <p>Emita no PGMEI e pague por Pix ou boleto. Depois registre aqui.</p>
            </div>
        </li>
        <li>
            <div class="n" aria-hidden="true">3</div>
            <div>
                <h3>O Dia 20 lembra do resto</h3>
                <p>Teto do MEI, DASN em 31 de maio, relatório mensal e lembretes 3 dias antes e no dia.</p>
            </div>
        </li>
    </ol>
</section>

<section class="secao wrap">
    <h2>Entenda sem jargão</h2>
    <p class="sub">As dúvidas que todo MEI tem.</p>
    <div class="faq">
        <details>
            <summary>O que é o DAS?</summary>
            <p>É a <b>guia mensal do MEI</b>: um boleto único que junta INSS, ISS e ICMS. {{ \App\Domain\Obligations\MeiReference::dasGuideSummary() }} Você emite no PGMEI, da Receita Federal, e paga por Pix ou boleto.</p>
        </details>
        <details>
            <summary>O que acontece em caso de atraso?</summary>
            <p>O valor cresce: <b>multa de 0,33% ao dia</b> (limitada a 20%) mais juros. E o CNPJ fica com pendência, o que trava emissão de nota e benefícios do INSS. O PGMEI já calcula tudo na guia — é só emitir o mês atrasado e pagar.</p>
        </details>
        <details>
            <summary>O que é a DASN?</summary>
            <p>É a <b>declaração anual</b>: uma vez por ano você informa quanto faturou no ano anterior. O prazo oficial é <b>31 de maio</b> — quando cai no fim de semana, confirme no portal oficial ou com um contador antes de contar com o próximo dia útil. O Dia 20 já soma o faturamento para você.</p>
        </details>
        <details>
            <summary>O MEI precisa declarar Imposto de Renda?</summary>
            <p>Às vezes. O DAS é da empresa; o <b>IRPF é seu, pessoa física</b>. Parte do faturamento é isenta — <b>32%</b> para serviços, <b>8%</b> para comércio e <b>16%</b> para transporte de passageiros. O resto pode ser tributável: quem passou de <b>R$ 35.584,00</b> em 2025 precisa declarar até <b>29 de maio de 2026</b>. <a href="{{ $taxRoute }}">Simular agora →</a></p>
        </details>
    </div>
</section>
@endsection
