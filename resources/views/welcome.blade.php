@extends('layouts.app')

@section('content')
@php
    $monthNames = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];
    $monthShort = [1=>'jan',2=>'fev',3=>'mar',4=>'abr',5=>'mai',6=>'jun',7=>'jul',8=>'ago',9=>'set',10=>'out',11=>'nov',12=>'dez'];
@endphp

<div class="landing">
    {{-- Masthead / hero: editorial spread, calendar is the protagonist --}}
    <section class="landing-mast" aria-labelledby="landing-title">
        <div class="container-page landing-mast-inner">
            <div class="landing-mast-copy">
                <p class="landing-kicker">Para o MEI</p>
                <h1 id="landing-title" class="landing-title">O calendário do seu MEI,<br>com o <span class="landing-title-stamp">20</span> em evidência.</h1>
                <p class="landing-lead">
                    O DAS-MEI vence todo dia 20. A DASN-SIMEI vai até 31 de maio.
                    O Dia 20 reúne os prazos do ano numa folha só, marca o que foi pago e avisa antes do vencimento.
                </p>
                <div class="landing-cta-row">
                    <a class="btn" href="{{ route('register') }}">Criar minha conta</a>
                    <a class="landing-link" href="{{ route('login') }}">Já tenho conta</a>
                </div>
                <p class="landing-trust">Gratuito para usar. Sem cálculo de imposto, sem integração com o governo.</p>
            </div>

            <div class="landing-mast-note" aria-label="Resumo">
                <div class="ledger-slip">
                    <div class="ledger-slip-top">
                        <span class="mono ledger-slip-label">Folha de prazos</span>
                        <span class="mono ledger-slip-year">{{ $demoYear }}</span>
                    </div>
                    <p class="ledger-slip-name font-display">{{ $demoBusinessName }}</p>
                    <div class="ledger-slip-lines" aria-hidden="true">
                        <div class="ledger-slip-line"><span>DAS-MEI</span><span class="mono">todo dia 20</span></div>
                        <div class="ledger-slip-line"><span>DASN-SIMEI</span><span class="mono">até 31/05</span></div>
                        <div class="ledger-slip-line"><span>Lembrete</span><span class="mono">7d · 3d · no dia</span></div>
                    </div>
                    <p class="ledger-slip-foot">O Dia 20 não substitui o PGMEI nem um contador.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- The calendar demo: protagonist --}}
    <section class="landing-demo" aria-labelledby="demo-title">
        <div class="container-page">
            <div class="landing-demo-head">
                <div>
                    <p class="landing-kicker">Demonstração</p>
                    <h2 id="demo-title" class="landing-section-title">O ano inteiro, numa folha.</h2>
                    <p class="landing-section-sub">Um exemplo com dados fictícios. Clique em um mês para ver as obrigações — é assim que o Dia 20 funciona.</p>
                </div>
                <div class="landing-demo-legend" aria-label="Legenda de status">
                    <span class="legend-item"><span class="stamp stamp-paid">Pago</span></span>
                    <span class="legend-item"><span class="stamp stamp-overdue">Atrasado</span></span>
                    <span class="legend-item"><span class="stamp stamp-soon">Vence em 7 dias</span></span>
                    <span class="legend-item"><span class="stamp stamp-open">Em aberto</span></span>
                </div>
            </div>

            <div class="demo-sheet card" x-data="{ selected: {{ (int) now('America/Sao_Paulo')->format('n') }} }">
                <div class="demo-sheet-head">
                    <div>
                        <p class="mono" style="font-size:0.6875rem;letter-spacing:0.08em;text-transform:uppercase;color:var(--color-slate-meta);">Ano-calendário</p>
                        <p class="font-display" style="font-size:1.75rem;line-height:2.25rem;margin-top:0.25rem;">{{ $demoYear }}</p>
                    </div>
                    <p class="muted" style="font-size:0.8125rem;max-width:280px;text-align:right;">Exemplo: {{ $demoBusinessName }}</p>
                </div>

                <div class="demo-grid" aria-label="Meses do ano de exemplo">
                    @foreach (range(1, 12) as $m)
                        @php
                            $items = $demoByMonth[$m] ?? [];
                            $name = $monthNames[$m];
                            $status = $demoStatuses[$m] ?? 'open';
                            $markerClass = match($status) {
                                'paid' => 'is-paid',
                                'overdue' => 'is-overdue',
                                'due_soon' => 'is-soon',
                                default => '',
                            };
                            $statusLabel = match($status) {
                                'paid' => 'Pago',
                                'overdue' => 'Atrasado',
                                'due_soon' => 'Vence em 7 dias',
                                default => 'Em aberto',
                            };
                            $stampClass = match($status) {
                                'paid' => 'stamp-paid',
                                'overdue' => 'stamp-overdue',
                                'due_soon' => 'stamp-soon',
                                default => 'stamp-open',
                            };
                        @endphp
                        <button type="button"
                            class="demo-month"
                            :class="selected === {{ $m }} ? 'demo-month-selected' : ''"
                            @click="selected = {{ $m }}"
                            :aria-pressed="selected === {{ $m }}">
                            <div class="demo-month-top">
                                <span class="demo-month-name">{{ $name }}</span>
                                <span class="cal-day20 {{ $markerClass }}">20</span>
                            </div>
                            <div class="demo-month-meta">
                                <span class="mono muted" style="font-size:0.6875rem;">{{ str_pad((string)$m, 2, '0', STR_PAD_LEFT) }}/{{ $demoYear }}</span>
                                <span class="stamp {{ $stampClass }}">{{ $statusLabel }}</span>
                            </div>
                        </button>
                    @endforeach
                </div>

                <div class="demo-detail" aria-live="polite">
                    @foreach (range(1, 12) as $m)
                        @php
                            $items = $demoByMonth[$m] ?? [];
                            $name = $monthNames[$m];
                        @endphp
                        <div x-show="selected === {{ $m }}" x-cloak class="demo-detail-inner">
                            <div class="demo-detail-head">
                                <div>
                                    <p class="page-kicker">Mês selecionado</p>
                                    <h3 class="demo-detail-title">{{ $name }} de {{ $demoYear }}</h3>
                                </div>
                                <p class="mono muted" style="font-size:0.75rem;">{{ count($items) }} {{ count($items) === 1 ? 'obrigação' : 'obrigações' }}</p>
                            </div>
                            @if (count($items) === 0)
                                <p class="muted" style="font-size:0.875rem;">Sem obrigações neste mês.</p>
                            @else
                                <div class="demo-detail-list">
                                    @foreach ($items as $ob)
                                        <div class="demo-detail-row">
                                            <div class="demo-detail-main">
                                                <p class="ledger-kind">{{ $ob->kind->label() }}</p>
                                                <p class="muted" style="font-size:0.8125rem;margin-top:0.125rem;">
                                                    Competência <span class="mono">{{ $ob->competence }}</span>
                                                    <span class="muted">·</span>
                                                    vencimento nominal <span class="mono">{{ $ob->dueDateLabel() }}</span>
                                                </p>
                                                @if ($ob->fallsOnNonBusinessDay)
                                                    <p style="font-size:0.75rem;color:var(--color-ink-muted);margin-top:0.375rem;">
                                                        Cai em dia sem expediente. Dia útil seguinte: <span class="mono">{{ $ob->nextBusinessDayLabel() }}</span>. Recomendação conservadora: pagar até o dia útil anterior e confirmar no PGMEI.
                                                    </p>
                                                @endif
                                            </div>
                                            <div class="demo-detail-status">
                                                @php
                                                    $st = $demoStatuses[$m] ?? 'open';
                                                    $sc = match($st) { 'paid' => 'stamp-paid', 'overdue' => 'stamp-overdue', 'due_soon' => 'stamp-soon', default => 'stamp-open' };
                                                    $sl = match($st) { 'paid' => 'Pago', 'overdue' => 'Atrasado', 'due_soon' => 'Vence em 7 dias', default => 'Em aberto' };
                                                @endphp
                                                <span class="stamp {{ $sc }}">{{ $sl }}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
            <p class="demo-caption">Os dados acima são fictícios. No seu cadastro, o Dia 20 calcula as competências a partir da abertura do seu MEI.</p>
        </div>
    </section>

    {{-- What it does / doesn't — honest, no alternating sections --}}
    <section class="landing-info" aria-labelledby="info-title">
        <div class="container-page landing-info-inner">
            <div class="landing-info-block">
                <p class="landing-kicker">O que faz</p>
                <h2 id="info-title" class="landing-section-title">Um lugar só para o prazo não sumir.</h2>
                <ul class="landing-list">
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Mostra os prazos do DAS-MEI e da DASN-SIMEI do seu MEI, mês a mês.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Marca o dia 20 como data nominal e avisa quando cai em dia sem expediente, mostrando o dia útil seguinte.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Deixa você registrar o pagamento (data e valor opcional) e desfazer se precisar.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Envia lembrete por e-mail 7 dias antes, 3 dias antes ou no dia — você escolhe.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Exporta o ano em calendário (.ics) e planilha (CSV), e imprime uma folha limpa.</span></li>
                </ul>
            </div>

            <div class="landing-info-block landing-info-block-limit">
                <p class="landing-kicker">O que o Dia 20 não faz</p>
                <h2 class="landing-section-title">Limites claros.</h2>
                <ul class="landing-list">
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Não calcula imposto.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Não paga o DAS.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Não integra com PGMEI ou Receita Federal.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Não substitui o PGMEI nem um contador.</span></li>
                </ul>
                <div class="landing-notice">
                    <p class="landing-notice-title">Aviso importante</p>
                    <p class="landing-notice-text">Quando o dia 20 cai em dia sem expediente, as fontes oficiais divergem sobre antecipar ou prorrogar. O Dia 20 mostra as duas datas e recomenda a opção conservadora: pagar até o dia útil anterior e confirmar no PGMEI.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Closing CTA (simple, not dark block) --}}
    <section class="landing-close" aria-labelledby="close-title">
        <div class="container-page landing-close-inner">
            <div>
                <p class="landing-kicker">Começar</p>
                <h2 id="close-title" class="landing-section-title">Cadastre seu MEI e veja o ano.</h2>
                <p class="landing-section-sub">Leva um minuto. Você informa CNPJ, nome e data de abertura.</p>
            </div>
            <div class="landing-close-actions">
                <a class="btn" href="{{ route('register') }}">Criar minha conta</a>
            </div>
        </div>
    </section>
</div>
@endsection
