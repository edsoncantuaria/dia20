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
    $compLabel = $nextDas ? MeiReference::competenceLabel($nextDas->competence) : 'mês anterior';
    $dasnRoute = $authBusiness ? route('dasn.show', ['business' => $authBusiness, 'year' => $year]) : route('register');
    $taxRoute = $authBusiness ? route('tax.show', ['business' => $authBusiness, 'year' => $year]) : route('register');
    $revenueRoute = $authBusiness ? route('revenues.index', ['business' => $authBusiness, 'year' => $year]) : route('register');
    $yearRoute = $authBusiness ? route('year.show', ['year' => $year]) : route('register');
    $monthRoute = $authBusiness ? route('month.show', ['year' => (int) $effectiveDue->format('Y'), 'month' => (int) $effectiveDue->format('n')]) : route('register');
@endphp

<section class="hero wrap animar">
    <p class="eyebrow">Próximo vencimento · DAS-MEI · <span class="hoje">hoje, {{ $todayFormatted }}</span></p>
    <div class="prox">
        <h1 class="dia-gigante">{{ $dueDay }}<small> de {{ $dueMonthName }}</small></h1>
        <div class="quando">
            {{ $dueWeekday }}
            <span class="semana">DAS-MEI · competência {{ $compLabel }} · guia de {{ $guideLabel }}</span>
        </div>
        <div class="contagem">
            <div class="num">{{ $daysUntil }} <small>{{ $daysUntil === 1 ? 'dia' : 'dias' }}</small></div>
            <div class="rot">{{ $daysUntil === 0 ? 'vence hoje' : 'faltam para vencer' }}</div>
        </div>
    </div>
    <p class="lead">
        O DAS vence todo dia 20 — e o Dia 20 mostra para qual dia útil ele vai.
        <x-info-popover label="Sobre o dia útil do vencimento">
            Quando o dia 20 cai no fim de semana ou no feriado, o vencimento vai para o próximo dia útil. Registre o pagamento quando pagar.
        </x-info-popover>
    </p>
    <div class="acoes">
        @if ($authBusiness)
            <a class="btn" href="{{ $monthRoute }}">Registrar pagamento →</a>
            <a class="btn btn-sec" href="{{ $yearRoute }}">Ver o ano</a>
        @else
            <a class="btn" href="{{ route('register') }}">Criar conta grátis →</a>
            <a class="btn btn-sec" href="{{ route('login') }}">Entrar</a>
        @endif
    </div>
</section>

<section class="secao wrap animar d1">
    <h2>O que vence agora</h2>
    <p class="sub">Só o que está na sua frente. O resto do ano está na página do DAS.</p>
    <div class="card">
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
    <div class="passos">
        <div class="passo">
            <div class="n">1</div>
            <h3>O DAS vence dia 20</h3>
            <p>Todo mês. Se o dia 20 não for dia útil, vai para o próximo dia útil.</p>
        </div>
        <div class="passo">
            <div class="n">2</div>
            <h3>Você emite a guia no PGMEI</h3>
            <p>Emita no PGMEI e pague por Pix ou boleto. Depois registre aqui.</p>
        </div>
        <div class="passo">
            <div class="n">3</div>
            <h3>O Dia 20 lembra do resto</h3>
            <p>Teto do MEI, DASN em 31 de maio, relatório mensal e lembretes 3 dias antes e no dia.</p>
        </div>
    </div>
</section>

<section class="secao wrap">
    <h2>Entenda sem jargão</h2>
    <p class="sub">As dúvidas que todo MEI tem.</p>
    <div class="faq">
        <details>
            <summary>O que é o DAS?</summary>
            <p>É a <b>guia mensal do MEI</b>: um boleto único que junta INSS, ISS e ICMS. Em 2026 ele custa <b>R$ 82,05</b> para comércio, <b>R$ 86,05</b> para serviços e <b>R$ 87,05</b> para quem faz os dois. Você emite no PGMEI, da Receita Federal, e paga por Pix ou boleto.</p>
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
