@extends('layouts.app')

@section('content')
@php
    $monthNames = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];
    $demoStatuses = [
        1 => 'paid', 2 => 'paid', 3 => 'paid', 4 => 'overdue', 5 => 'due_soon',
        6 => 'open', 7 => 'open', 8 => 'open', 9 => 'open', 10 => 'open', 11 => 'open', 12 => 'open',
    ];
    $statusLabel = fn(string $s) => match($s) { 'paid' => 'Pago', 'overdue' => 'Atrasado', 'due_soon' => 'Vence em 7 dias', default => 'Em aberto' };
    $stampClass = fn(string $s) => match($s) { 'paid' => 'stamp-paid', 'overdue' => 'stamp-overdue', 'due_soon' => 'stamp-soon', default => 'stamp-open' };
    $markerClass = fn(string $s) => match($s) { 'paid' => 'is-paid', 'overdue' => 'is-overdue', 'due_soon' => 'is-soon', default => '' };
@endphp

<div class="landing" data-landing-root>
    {{-- Hero: problema -> promessa, calendário como assinatura --}}
    <section class="landing-mast reveal-on-scroll" aria-labelledby="landing-title">
        <div class="container-page landing-mast-inner">
            <div class="landing-mast-copy">
                <p class="landing-kicker">Para o MEI</p>
                <h1 id="landing-title" class="landing-title">O <span class="landing-title-stamp">20</span> não precisa pegar você de surpresa.</h1>
                <p class="landing-lead">
                    O DAS-MEI vence todo dia 20. A DASN-SIMEI vai até 31 de maio.
                    O Dia 20 coloca os prazos do ano numa folha só, marca o que foi pago e avisa antes do vencimento.
                </p>
                <div class="landing-cta-row">
                    <a class="btn" href="{{ route('register') }}" data-cta="primary">Criar minha conta</a>
                    <a class="landing-link" href="#demonstracao">Ver a demonstração</a>
                </div>
                <p class="landing-trust">Gratuito para usar. Sem cálculo de imposto, sem integração com o governo.</p>
                <div class="landing-proof-row" aria-label="Números reais do projeto">
                    <div class="landing-proof">
                        <span class="landing-proof-num mono" data-counter="143">143</span>
                        <span class="landing-proof-label">testes automatizados</span>
                    </div>
                    <div class="landing-proof">
                        <span class="landing-proof-num mono" data-counter="12">12</span>
                        <span class="landing-proof-label">meses na folha</span>
                    </div>
                    <div class="landing-proof">
                        <span class="landing-proof-num mono" data-counter="3">3</span>
                        <span class="landing-proof-label">opções de lembrete</span>
                    </div>
                </div>
            </div>

            <div class="landing-mast-note" aria-label="Resumo do produto">
                <div class="ledger-slip" data-signature="slip">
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
                    <div class="signature-limit" aria-label="Exemplo de limite anual do MEI">
                        <div class="signature-limit-head">
                            <span class="signature-limit-label">Limite anual (exemplo)</span>
                            <span class="mono signature-limit-value">R$ 81.000</span>
                        </div>
                        <div class="signature-limit-track" role="img" aria-label="Barra de exemplo: 62% do limite anual preenchido">
                            <div class="signature-limit-fill" data-signature-bar style="width:62%"></div>
                            <span class="signature-limit-mark signature-limit-mark-80" aria-hidden="true"></span>
                            <span class="signature-limit-mark signature-limit-mark-100" aria-hidden="true"></span>
                        </div>
                        <p class="signature-limit-foot">O Dia 20 acompanha a faixa (80%, limite, 20% de tolerância). Não calcula imposto.</p>
                    </div>
                    <p class="ledger-slip-foot">O Dia 20 não substitui o PGMEI nem um contador.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Problema -> solução --}}
    <section class="landing-problem reveal-on-scroll" aria-labelledby="problem-title">
        <div class="container-page landing-problem-inner">
            <div>
                <p class="landing-kicker">O problema</p>
                <h2 id="problem-title" class="landing-section-title">O prazo é fixo. A rotina, não.</h2>
                <p class="landing-section-sub">O MEI tem poucas obrigações, mas elas não perdoam esquecimento: o DAS vence no dia 20 e a declaração anual tem data própria. Planilha, alarme solto e memória funcionam — até o mês em que não funcionam.</p>
            </div>
            <div class="landing-solution-card card">
                <p class="landing-kicker">A resposta do Dia 20</p>
                <ul class="landing-list">
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Uma folha anual com cada competência e seu vencimento nominal.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Aviso claro quando o dia 20 cai em dia sem expediente, com o dia útil seguinte.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Registro de pagamento e de receita bruta para acompanhar o limite do MEI.</span></li>
                </ul>
            </div>
        </div>
    </section>

    {{-- Demonstração (assinatura) --}}
    <section class="landing-demo reveal-on-scroll" id="demonstracao" aria-labelledby="demo-title">
        <div class="container-page">
            <div class="landing-demo-head">
                <div>
                    <p class="landing-kicker">Demonstração</p>
                    <h2 id="demo-title" class="landing-section-title">O ano inteiro, numa folha.</h2>
                    <p class="landing-section-sub">Exemplo com dados fictícios. Clique em um mês para ver a obrigação. Ao rolar, as guias do exemplo são carimbadas.</p>
                </div>
                <div class="landing-demo-legend" aria-label="Legenda de status">
                    <span class="legend-item"><span class="stamp stamp-paid">Pago</span></span>
                    <span class="legend-item"><span class="stamp stamp-overdue">Atrasado</span></span>
                    <span class="legend-item"><span class="stamp stamp-soon">Vence em 7 dias</span></span>
                    <span class="legend-item"><span class="stamp stamp-open">Em aberto</span></span>
                </div>
            </div>

            <div class="demo-sheet card" data-signature="calendar" x-data="{ selected: {{ (int) now('America/Sao_Paulo')->format('n') }} }">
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
                            $name = $monthNames[$m];
                            $status = $demoStatuses[$m] ?? 'open';
                        @endphp
                        <button type="button"
                            class="demo-month"
                            data-demo-month="{{ $m }}"
                            data-demo-status="{{ $status }}"
                            :class="selected === {{ $m }} ? 'demo-month-selected' : ''"
                            @click="selected = {{ $m }}"
                            :aria-pressed="selected === {{ $m }}">
                            <div class="demo-month-top">
                                <span class="demo-month-name">{{ $name }}</span>
                                <span class="cal-day20 {{ $markerClass($status) }}" data-day20>20</span>
                            </div>
                            <div class="demo-month-meta">
                                <span class="mono muted" style="font-size:0.6875rem;">{{ str_pad((string)$m, 2, '0', STR_PAD_LEFT) }}/{{ $demoYear }}</span>
                                <span class="stamp {{ $stampClass($status) }}" data-demo-stamp>{{ $statusLabel($status) }}</span>
                            </div>
                        </button>
                    @endforeach
                </div>

                <div class="demo-detail" aria-live="polite">
                    @foreach (range(1, 12) as $m)
                        @php $items = $demoByMonth[$m] ?? []; $name = $monthNames[$m]; @endphp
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
                                                @php $st = $demoStatuses[$m] ?? 'open'; @endphp
                                                <span class="stamp {{ $stampClass($st) }}">{{ $statusLabel($st) }}</span>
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

    {{-- Recursos com prova --}}
    <section class="landing-features reveal-on-scroll" aria-labelledby="features-title">
        <div class="container-page">
            <p class="landing-kicker">Recursos</p>
            <h2 id="features-title" class="landing-section-title">O essencial, com prova.</h2>
            <div class="landing-feature-grid">
                <article class="landing-feature card">
                    <p class="landing-feature-eyebrow mono">Prazo</p>
                    <h3 class="landing-feature-title">Calendário do ano</h3>
                    <p class="landing-feature-text">DAS-MEI e DASN-SIMEI calculados por competência, a partir da abertura do seu MEI. O dia 20 fica marcado em cada mês.</p>
                </article>
                <article class="landing-feature card">
                    <p class="landing-feature-eyebrow mono">Dia útil</p>
                    <h3 class="landing-feature-title">Fim de semana e feriado</h3>
                    <p class="landing-feature-text">Quando o vencimento cai em dia sem expediente, o Dia 20 mostra a data nominal e o próximo dia útil — sem afirmar prazo definitivo.</p>
                </article>
                <article class="landing-feature card">
                    <p class="landing-feature-eyebrow mono">Controle</p>
                    <h3 class="landing-feature-title">Pagamento registrado</h3>
                    <p class="landing-feature-text">Marque como pago com data e valor opcional. Errou? Desfaça. O status muda na hora (pago, em aberto, vence em 7 dias, atrasado).</p>
                </article>
                <article class="landing-feature card">
                    <p class="landing-feature-eyebrow mono">Faturamento</p>
                    <h3 class="landing-feature-title">Limite do MEI à vista</h3>
                    <p class="landing-feature-text">Registre a receita bruta e acompanhe a faixa: dentro do limite, atenção (80%), excesso com tolerância de 20% ou acima dela. Sem cálculo de imposto.</p>
                </article>
                <article class="landing-feature card">
                    <p class="landing-feature-eyebrow mono">Lembrete</p>
                    <h3 class="landing-feature-title">Aviso por e-mail</h3>
                    <p class="landing-feature-text">Escolha receber 7 dias antes, 3 dias antes e/ou no dia. O comando de lembretes respeita a sua preferência.</p>
                </article>
                <article class="landing-feature card">
                    <p class="landing-feature-eyebrow mono">Saída</p>
                    <h3 class="landing-feature-title">Calendário e planilha</h3>
                    <p class="landing-feature-text">Exporte o ano em .ics (agenda) ou CSV, e imprima uma folha limpa. Seus dados também podem ser exportados na conta.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- O que faz / não faz (limites claros) --}}
    <section class="landing-info reveal-on-scroll" aria-labelledby="info-title">
        <div class="container-page landing-info-inner">
            <div class="landing-info-block">
                <p class="landing-kicker">O que faz</p>
                <h2 id="info-title" class="landing-section-title">Um lugar só para o prazo não sumir.</h2>
                <ul class="landing-list">
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Mostra os prazos do DAS-MEI e da DASN-SIMEI do seu MEI, mês a mês.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Marca o dia 20 como data nominal e mostra o dia útil seguinte quando cai em fim de semana ou feriado nacional.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Registra pagamento (data e valor opcional) e permite desfazer.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Registra receita bruta mensal e calcula a faixa do limite anual do MEI.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Consulta CNPJ na BrasilAPI para preencher o cadastro (opcional).</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Exporta .ics, CSV e folha para impressão.</span></li>
                </ul>
            </div>

            <div class="landing-info-block landing-info-block-limit">
                <p class="landing-kicker">O que o Dia 20 não faz</p>
                <h2 class="landing-section-title">Limites claros.</h2>
                <ul class="landing-list">
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Não calcula imposto.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Não paga o DAS.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Não integra com PGMEI ou Receita Federal.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Não emite nota fiscal.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Não calcula imposto sobre excesso de faturamento nem orienta decisão contábil.</span></li>
                    <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Não substitui o PGMEI nem um contador.</span></li>
                </ul>
                <div class="landing-notice">
                    <p class="landing-notice-title">Aviso importante</p>
                    <p class="landing-notice-text">Quando o dia 20 cai em dia sem expediente, as fontes oficiais divergem sobre antecipar ou prorrogar. O Dia 20 mostra as duas datas e recomenda a opção conservadora: pagar até o dia útil anterior e confirmar no PGMEI.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Como funciona --}}
    <section class="landing-how reveal-on-scroll" aria-labelledby="how-title">
        <div class="container-page">
            <p class="landing-kicker">Como funciona</p>
            <h2 id="how-title" class="landing-section-title">Três passos, um minuto.</h2>
            <ol class="landing-steps">
                <li class="landing-step">
                    <span class="landing-step-num mono">1</span>
                    <h3 class="landing-step-title">Cadastre seu MEI</h3>
                    <p class="landing-step-text">Informe CNPJ, nome e data de abertura. A consulta de CNPJ pode preencher o nome para você.</p>
                </li>
                <li class="landing-step">
                    <span class="landing-step-num mono">2</span>
                    <h3 class="landing-step-title">Veja o ano</h3>
                    <p class="landing-step-text">O calendário mostra cada competência, o status e o que fazer quando o prazo cai em dia sem expediente.</p>
                </li>
                <li class="landing-step">
                    <span class="landing-step-num mono">3</span>
                    <h3 class="landing-step-title">Marque e acompanhe</h3>
                    <p class="landing-step-text">Registre pagamentos e receitas, receba lembretes e exporte o ano quando precisar.</p>
                </li>
            </ol>
        </div>
    </section>

    {{-- Planos / contratação --}}
    <section class="landing-plans reveal-on-scroll" aria-labelledby="plans-title">
        <div class="container-page">
            <p class="landing-kicker">Uso e contratação</p>
            <h2 id="plans-title" class="landing-section-title">Comece pelo piloto.</h2>
            <p class="landing-section-sub">O Dia 20 é um produto em evolução. O código é aberto (MIT) e você pode rodar localmente. Para uso acompanhado, implantação ou adaptação, fale direto com o Edson.</p>
            <div class="landing-plan-grid">
                <article class="card landing-plan">
                    <p class="landing-plan-name">Código aberto</p>
                    <p class="landing-plan-price font-display">Gratuito</p>
                    <p class="landing-plan-desc">Para rodar por conta própria, estudar o código e contribuir.</p>
                    <ul class="landing-list">
                        <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Código-fonte MIT no repositório</span></li>
                        <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Rodar localmente com PHP + SQLite</span></li>
                        <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Sem custo de licença</span></li>
                    </ul>
                    <a class="btn btn-secondary" href="{{ route('register') }}">Criar conta local</a>
                </article>
                <article class="card landing-plan landing-plan-featured">
                    <p class="landing-plan-name">Piloto acompanhado</p>
                    <p class="landing-plan-price font-display">Sob conversa</p>
                    <p class="landing-plan-desc">Para quem quer usar com apoio: implantação, ajustes e rotina de lembretes.</p>
                    <ul class="landing-list">
                        <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Implantação e configuração</span></li>
                        <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Ajustes ao fluxo do seu negócio</span></li>
                        <li><span class="landing-list-mark" aria-hidden="true">—</span><span>Contato direto com o desenvolvedor</span></li>
                    </ul>
                    <a class="btn" href="https://edsondev.com.br" rel="noopener noreferrer">Falar com o Edson</a>
                </article>
            </div>
            <p class="demo-caption">Preços de serviço não são fixos aqui: o escopo define o valor. O contato abre a conversa sem compromisso.</p>
        </div>
    </section>

    {{-- FAQ --}}
    <section class="landing-faq reveal-on-scroll" aria-labelledby="faq-title">
        <div class="container-page landing-faq-inner">
            <div>
                <p class="landing-kicker">Perguntas frequentes</p>
                <h2 id="faq-title" class="landing-section-title">Dúvidas comuns.</h2>
            </div>
            <div class="faq-list">
                <details class="faq-item">
                    <summary class="faq-q">O Dia 20 paga o DAS por mim?</summary>
                    <div class="faq-a"><p>Não. Ele mostra o prazo, registra o pagamento que você informou e ajuda a lembrar. O pagamento continua sendo feito no PGMEI/canal oficial.</p></div>
                </details>
                <details class="faq-item">
                    <summary class="faq-q">O que acontece quando o dia 20 cai no fim de semana?</summary>
                    <div class="faq-a"><p>O app mostra a data nominal (dia 20) e o próximo dia útil. Como as fontes oficiais divergem, a recomendação é conservadora: pagar até o dia útil anterior e confirmar no PGMEI.</p></div>
                </details>
                <details class="faq-item">
                    <summary class="faq-q">O Dia 20 calcula imposto ou desenquadramento?</summary>
                    <div class="faq-a"><p>Não. Ele registra a receita bruta e mostra faixas de atenção em relação ao limite anual do MEI. Para decisão contábil ou tributária, consulte um contador e o portal oficial.</p></div>
                </details>
                <details class="faq-item">
                    <summary class="faq-q">Meus dados ficam onde?</summary>
                    <div class="faq-a"><p>Na instalação que você rodar (por padrão, SQLite local). A consulta de CNPJ só acontece quando você clica em "Buscar CNPJ". O repositório inclui uma nota de privacidade em <span class="mono">docs/privacy.md</span>.</p></div>
                </details>
                <details class="faq-item">
                    <summary class="faq-q">Precisa de contador?</summary>
                    <div class="faq-a"><p>O Dia 20 não substitui contador. Ele organiza prazos e registros. Para obrigações, enquadramento e casos específicos, o contador é a referência certa.</p></div>
                </details>
            </div>
        </div>
    </section>

    {{-- CTA final --}}
    <section class="landing-close reveal-on-scroll" aria-labelledby="close-title">
        <div class="container-page landing-close-inner">
            <div>
                <p class="landing-kicker">Começar</p>
                <h2 id="close-title" class="landing-section-title">Cadastre seu MEI e veja o ano.</h2>
                <p class="landing-section-sub">Leva um minuto. Você informa CNPJ, nome e data de abertura.</p>
            </div>
            <div class="landing-close-actions">
                <a class="btn" href="{{ route('register') }}" data-cta="primary-bottom">Criar minha conta</a>
                <a class="btn btn-secondary" href="https://edsondev.com.br" rel="noopener noreferrer">Falar com o Edson</a>
            </div>
        </div>
    </section>

    <footer class="landing-footer" aria-label="Rodapé">
        <div class="container-page landing-footer-inner">
            <p class="landing-footer-brand"><span class="font-display" style="font-size:1.125rem;">Dia 20</span> <span class="muted">· prazos do MEI</span></p>
            <nav class="landing-footer-links" aria-label="Links do rodapé">
                <a href="{{ route('register') }}">Criar conta</a>
                <a href="{{ route('login') }}">Entrar</a>
                <a href="https://edsondev.com.br" rel="noopener noreferrer">Edson Cazarin</a>
                <a href="https://edsondev.com.br" rel="noopener noreferrer">Contato</a>
            </nav>
            <p class="landing-footer-note">O Dia 20 não substitui o PGMEI nem um contador. Confira sempre no portal oficial. <span class="muted">© {{ date('Y') }} Edson Cazarin.</span></p>
        </div>
    </footer>
</div>
@endsection
