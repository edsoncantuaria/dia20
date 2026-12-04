# Dia 20 — especificação

Produto: app web brasileiro (somente PT-BR) para o MEI nunca esquecer o DAS mensal e a declaração anual (DASN-SIMEI).
Vendável a um usuário final real. Nome: **Dia 20** (o DAS-MEI vence todo dia 20). Domínio de demo: dia20.edsondev.com.br (não publicar).
Issue de origem: edsoncantuaria/edsoncantuaria#54. Stack: Laravel 13, PHP 8.5, SQLite, Blade + Alpine + Tailwind 4 (Vite), PHPUnit, Playwright + axe, Pint, Larastan.

## Regras de negócio (fatos conferidos em 2026-12-04, ver SOURCES.md; não inventar além disto)
- DAS-MEI: vence todo dia 20, referente à competência do mês anterior.
- Se o dia 20 cair em sábado, domingo ou feriado nacional, as fontes divergem (Sebrae/Receita: prorroga para o primeiro dia útil seguinte; textos antigos pedem antecipar). O produto mostra a data nominal (dia 20), marca "cai em dia sem expediente" e mostra ao lado "dia útil seguinte" como informação, com a recomendação conservadora de pagar até o dia útil anterior e o link para o PGMEI. Nunca afirmar prazo definitivo nesses casos.
- DASN-SIMEI: declaração anual do ano-calendário anterior, prazo até 31 de maio. Mesmo critério de dia sem expediente.
- Feriados nacionais fixos e móveis (Carnaval não é feriado nacional oficial; Sexta-feira Santa e Corpus Christi: Corpus Christi é ponto facultativo federal, tratar como "ponto facultativo", não como feriado). Implementar a Páscoa por algoritmo (Meeus/Jones/Butcher) e testar para vários anos.
- Não calcula imposto, não paga, não integra PGMEI/Receita. O usuário marca "pago". Aviso fixo: "O Dia 20 não substitui o PGMEI nem um contador."
- Quem está dentro do MEI: usuário cadastra apenas CNPJ (validação de dígitos verificadores), nome do negócio, data de abertura, atividade (comércio/indústria, serviços, ambos — só rótulo, sem valor de imposto). Não exibir valor oficial do DAS; o usuário pode anotar o valor pago (opcional, livre).

## Produto (telas, todas em PT-BR)
1. Landing pública com composição PRÓPRIA (papel carimbado/ledger, o calendário como protagonista; não repetir o esqueleto hero centralizado + selo + moldura escura + FAQ + CTA escuro). Sem métricas/depoimentos inventados. Seção honesta "o que o Dia 20 não faz".
2. Registro, login e recuperação de senha PRÓPRIOS e bonitos; recuperação REAL (e-mail com link de uso único; em dev usar log mailer + teste que prova o fluxo); nunca exibir credencial na tela (demo só no README/seed). Política de senha mínima 10 caracteres.
3. Onboarding de 1 passo: cadastrar o MEI (CNPJ, nome, abertura).
4. Painel "Ano": 12 meses em grade hairline, dia 20 destacado, carimbos por competência; painel lateral "o que vence agora" com ação "marcar como pago" (com data do pagamento e valor opcional) e "desfazer".
5. Tela do mês: lista de obrigações (DAS da competência anterior, DASN em maio), carimbo, observações, histórico.
6. Lembretes: preferências (7 dias antes, 3 dias antes, no dia); lista "vence em 7 dias" na UI; e-mail de lembrete via comando agendado (`dia20:lembretes`) com Mailable real, testado com Mail::fake; nada de envio real no CI.
7. Exportar o ano em .ics (calendário) e CSV; imprimir (CSS de impressão "folha de prazos do ano").
8. Conta: alterar senha, apagar conta (modal de sistema de perigo, texto dizendo o que acontece), exportar dados.
9. Erros 403/404/419/429/500/503 próprios em PT-BR.
10. Todas as confirmações = modal do sistema acessível (alertdialog, foco preso, Esc). NUNCA alert/confirm/prompt nativos.
11. Offline-friendly: PWA básico (manifest + service worker simples de cache do shell); logo simples e marcante (SVG claro/escuro, favicon, ícones PWA, OG).

## Qualidade exigida
- Dados: migrations, models, policies (usuário só vê seus dados), form requests, rate limit em login/registro/recuperação, cabeçalhos de segurança (CSP compatível), CSRF, senha com hash.
- Função pura `App\Domain\Obligations\Calendar::forYear(int $year, DateTimeImmutable $openedAt): list<Obligation>` testada à exaustão (fim de semana, feriados, Páscoa, ano bissexto, abertura no meio do ano: competências só a partir do mês de abertura).
- Estados derivados por data: em aberto, vence em até 7 dias, atrasado, pago (usar `Carbon::setTestNow` nos testes; fuso America/Sao_Paulo).
- Testes: PHPUnit (domínio + feature + policies + e-mail + recuperação de senha) e Playwright com axe (landing, login, ano, mês, modal) em 1440/768/360 sem rolagem horizontal, claro e escuro.
- Pint e Larastan limpos. Lighthouse público >= 95 (a11y/best-practices/SEO).
- README.md PT-BR (instalação, demo via seed com credencial só aqui, testes, aviso, data da consulta das fontes), SOURCES.md com links oficiais (Portal do Simples Nacional/PGMEI, gov.br) e data 2026-12-04, CHANGELOG.md, LICENSE MIT, docs/revisao.md com nota honesta.
- Dockerfile enxuto (php-fpm/frankenphp + sqlite) sem rodar build pesado aqui.
- Sem emojis na UI, sem "slop" (constelação de bolinhas, preloader falso, glow neon, marquee, heatmap falso, grid genérico de cards).

## Módulo de faturamento (v0.2.0)

- O usuário registra receitas brutas (data de recebimento, valor, atividade comércio/indústria ou serviços, com/sem nota, número da nota, documento do cliente opcional, observação).
- O app calcula o total acumulado no ano e compara com o limite anual do MEI: R$ 81.000,00. No ano de abertura, o limite é proporcional: R$ 6.750,00 x meses de atividade até dezembro, contando o mês de abertura.
- Faixas: dentro do limite (< 80%), atenção (80% a 100%), excesso dentro da tolerância (> 100% até 120%) e acima da tolerância (> 120%).
- O app não calcula imposto sobre o excesso nem orienta decisão contábil. Em excesso, orienta conferir no Portal do Simples Nacional e com o contador.
- Exibe resumo para DASN-SIMEI (total do ano, comércio/indústria e serviços) e relatório mensal das receitas brutas.
- Exporta CSV do ano (UTF-8 com BOM, ;, valores em reais com vírgula).
- Não emite nota fiscal; oferece link externo para o Emissor Nacional de NFS-e (gov.br).

## Consulta de CNPJ (v0.2.0)

- No onboarding, o CNPJ pode ser consultado na BrasilAPI (dados públicos). A consulta preenche o nome do negócio quando vazio e mostra razão social/situação/cidade-UF.
- A consulta é autenticada, limitada por usuário (20/min) e usa cache. Falha da API não bloqueia o cadastro manual.
