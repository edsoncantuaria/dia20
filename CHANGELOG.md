# Changelog

## [Unreleased]

### Implementação v3 “Só o dia 20” (2026-12-08)

- **Nova identidade visual v3:** fundo pedra `#F5F4F0`, superfície `#FFFFFF`, tinta `#1A1817`, vinho `#7E2231` como única cor de ação (com modo escuro coerente em `data-theme="dark"`), fontes self-hosted **Space Grotesk**, **Inter** e **IBM Plex Mono** (substituindo Newsreader e JetBrains Mono).
- **Selos sem verde:** pago em tinta sólida, atrasado em vinho sólido, vencendo em contorno vinho e em aberto em contorno cinza — sempre palavra + forma.
- **Limpeza de interface e popovers `ⓘ`:** removida a grade de calendário mensal e blocos longos inline; explicações movidas para popovers `ⓘ` clicáveis (com `Esc` e painel inferior no mobile).
- **Todas as 13 telas implementadas:**
  - Landing (`/`), DAS anual em lista (`/ano/{year}`), Ficha do mês com deslocamento `20 → 22` (`/ano/{year}/{month}`), Faturamento com medidor 80/100/120% e tabela editável ao vivo (`/negocio/{business}/faturamento/{year}`), Conta (`/conta`) e Auth (`/entrar`, `/registro`, `/esqueci-senha`, `/redefinir-senha`).
  - Novas rotas e telas: Financeiro com model/migration `Expense` (`/negocio/{business}/financeiro/{year}`), DASN (`/negocio/{business}/dasn/{year}`), Notas fiscais (`/negocio/{business}/notas`), Documentos com consulta CNPJ ao vivo (`/negocio/{business}/documentos`), Relatórios em PDF nativo `%PDF-1.4` (`/negocio/{business}/relatorios`), Simulador de crédito Price (`/simulador`) e Imposto de Renda MEI (`/negocio/{business}/imposto/{year}`).
- **Regra da DASN:** prazo padronizado em **31 de maio** em todas as telas e documentos, com popover de confirmação para consultar o portal oficial ou um contador quando cair em fim de semana.
- **Lembretes expandidos:** flags de DASN (`remind_dasn`), empregado (`has_employee`) e eSocial dia 7 (`remind_esocial`) na tabela `reminder_preferences`.
- **Qualidade e verificação:** 156 testes PHPUnit (473 asserções), PHPStan 0 erros, Pint aprovado, 81 testes Playwright + Axe (light/dark, 360/390/768/1440px), capturas e `preview.gif` regenerados, 0 arquivos acima de 300 linhas em `medir_codigo.py`.
- Documentação atualizada: `README.md`, `README.pt-BR.md`, `docs/identidade.md` e `CHANGELOG.md`.

### Padronização de vitrine (2026-12-05)

- README.md (EN) + README.pt-BR.md completo (anatomia do padrão, switcher, quickstart com saída real, tabela "O que valida" mapeada para testes, capturas).
- Landing de venda reescrita com animação-assinatura, contadores reais, FAQ e CTAs.
- SEO/acessibilidade: canonical/og:url, robots.txt, sitemap.xml, contraste validado por axe e por cálculo de estilo no e2e.
- Script determinístico `scripts/capture.mjs` (Playwright + sharp + ffmpeg) para screenshots, hero, og e GIF.
- Governança: CONTRIBUTING, SECURITY, CODE_OF_CONDUCT, CI, templates de issue/PR, docs/decisions.md, docs/SOURCES.md, docs/privacy.md.
- Scripts de gate: `composer check` (pint + phpstan + test) e `npm run check/build/test:e2e/screenshots`.

## 0.2.0 - 2026-12-04

### Interface (Fase B)

- Layout de app com sidebar (desktop), trilho de ícones (tablet) e navegação móvel com cartão no topo.
- Tema claro/escuro com persistência local e respeito a `prefers-color-scheme` (sem flash).
- Tela de ano, tela de mês, modal acessível, landing pública, telas de auth e conta, páginas de erro 403/404/419/429/500/503 em PT-BR e PWA.

### Faturamento e CNPJ

- Módulo de faturamento (receita bruta), limite anual/proporcional, resumo para DASN-SIMEI, consulta CNPJ (BrasilAPI) e exportação CSV.

## 0.1.0 - 2026-12-04

- Fase A: domínio de obrigações (DAS/DASN), autenticação própria, cadastro de MEI, painel ano/mês, marcação de pagamento, preferências de lembrete, exportações ICS/CSV/JSON, comando de lembretes, testes e qualidade.
