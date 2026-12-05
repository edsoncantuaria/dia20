# Changelog

## [Unreleased]

### Padronização de vitrine (2026-12-05)

- README.md (EN) + README.pt-BR.md completo (anatomia do padrão, switcher, quickstart com saída real, tabela "O que valida" mapeada para testes, capturas).
- Landing de venda reescrita com animação-assinatura (carimbos do calendário ao rolar + barra de limite), contadores reais, FAQ, planos/contratação honesta e CTAs (demo + edsondev.com.br).
- SEO/acessibilidade: canonical/og:url, robots.txt, sitemap.xml, contraste validado por axe e por cálculo de estilo no e2e.
- Script determinístico `scripts/capture.mjs` (Playwright + sharp + ffmpeg) para screenshots, hero, og e GIF.
- Governança: CONTRIBUTING, SECURITY, CODE_OF_CONDUCT, CI, templates de issue/PR, docs/decisions.md, docs/SOURCES.md, docs/privacy.md.
- Scripts de gate: `composer check` (pint + phpstan + test) e `npm run check/build/test:e2e/screenshots`.

## 0.2.0 - 2026-12-04

### Interface (Fase B)

- Layout de app com sidebar (desktop), trilho de ícones (tablet) e navegação móvel com cartão no topo.
- Tema claro/escuro com persistência local e respeito a `prefers-color-scheme` (sem flash).
- Tela de ano com grade de 12 meses, dia 20 destacado, carimbos de status e painel "O que vence agora".
- Tela de mês com lista tipo livro-caixa, observações e histórico de pagamento.
- Modal acessível reutilizável para confirmações (marcar como pago, desfazer, apagar conta).
- Landing pública com calendário anual demonstrativo (dados fictícios gerados pelo domínio).
- Telas próprias de login, registro, recuperação/redefinição de senha e onboarding do MEI.
- Tela de conta com alteração de senha, exportação de dados e exclusão com confirmação.
- Páginas de erro 403/404/419/429/500/503 em PT-BR.
- PWA: manifest, service worker, página offline, ícones, favicon, apple-touch-icon e imagem OG.
- CSS de impressão para folha de prazos do ano (A4).
- Fontes self-hosted (Newsreader, Inter, JetBrains Mono).
- Testes de navegador com Playwright + axe.

### Faturamento e CNPJ

- Módulo de faturamento (receita bruta): registro por data/valor/atividade/nota, totais mensais no formato do Relatório Mensal das Receitas Brutas e exportação CSV.
- Acompanhamento do limite anual do MEI (R$ 81.000,00), limite proporcional no ano de abertura (R$ 6.750,00 por mês) e faixas de atenção/excesso com mensagem honesta (sem cálculo de imposto do excesso).
- Resumo para DASN-SIMEI com separação comércio/indústria e serviços.
- Consulta de CNPJ no onboarding (BrasilAPI), com cache, throttling e fallback para preenchimento manual.
- Link externo para o Emissor Nacional de NFS-e (o Dia 20 não emite nota).
- Navegação com item "Faturamento" e resumo discreto na tela do ano quando houver lançamentos.

## 0.1.0 - 2026-12-04

- Fase A: domínio de obrigações (DAS/DASN), autenticação própria, cadastro de MEI, painel ano/mês, marcação de pagamento, preferências de lembrete, exportações ICS/CSV/JSON, comando de lembretes, testes e qualidade.
