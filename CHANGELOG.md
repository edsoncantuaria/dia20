# Changelog

## [Unreleased]

### Acento vermelho-tijolo (2026-12-30)

- Acento rosa-tinta `#9D174D` trocado por vermelho-tijolo `#8C3A12` nos temas claro e escuro, no favicon e no manifesto.

### Consulta de CNPJ completa (2026-12-14)

- **CNAE no retorno e na tela:** a consulta (BrasilAPI, dados públicos da Receita, cache de 24h) passa a devolver CNAE principal e secundários, abertura, natureza jurídica, porte e opção pelo MEI/Simples — só campos que a fonte realmente entrega.
- **Consulta arbitrária** em `/negocio/{business}/consulta-cnpj` (menu Mais e atalho em Documentos): qualquer CNPJ de cliente/fornecedor, com máscara, validação de dígito verificador e ficha cadastral.
- **Histórico da sessão** (máx. 10, sem duplicar, nada gravado no banco), com reconsulta em um toque e botão de limpar.
- **Modo honesto:** CNPJ inválido, não encontrado ou fonte fora do ar viram aviso claro, sem dado inventado; `LEGAL.md` documenta fonte, campos e limites (sem CPF/score/societário).

### Organizador de NFS-e (2026-12-14)

- **Upload de XML de NFS-e já emitida** em Notas fiscais: parser testado dos layouts Nacional (`infNFSe` + DPS) e ABRASF municipal, com fixtures sintéticas em `fixtures/nfse/` (3 válidas — tomador PJ e PF — e 1 inválida).
- **Estado "revisar"** para XML que não parseia ou sem valor/competência: guardado com o motivo, completável na tela de detalhe, sem entrar no faturamento até organizar.
- **Busca e filtro** por número, tomador, CNPJ/CPF e serviço, com combobox de situação; **detalhe** com tomador, ISS, valor líquido, código de verificação e download do XML; totais de valor e ISS da competência.
- **Vínculo com o faturamento** sem duplicar: dedupe pelo hash do arquivo e reaproveitamento de registro manual igual (número + valor + mês).
- `LEGAL.md` novo: não é emissor, sem conexão com prefeitura/portal nacional, schema extraído documentado.


### Diferenciação visual — v3 restaurada (2026-12-13)

- Landing em herói-pôster vinho com "20" gigante e régua interativa dos 12 meses (selo desliza para o dia útil); app de volta à pedra + vinho + Space Grotesk/IBM Plex Mono, selos sem verde.
- Favicon, ícone, logo, manifesto e cor de tema na identidade; contraste opaco nos estados da régua.
- Capturas regeneradas; `projeto.json` criado e docs de identidade atualizados.

### Parcelamento oficial de DAS em atraso (2026-12-08)

- **Nova tela Parcelamento (`/negocio/{business}/parcelamento`):** lista todos os DAS atrasados e não pagos desde a abertura do MEI até o ano corrente com soma nominal, simulador de parcelas (até 60x, parcela mínima R$ 50,00 via domínio `App\Domain\Installments\InstallmentPlan`), situação da DASN por ano e links oficiais para o serviço gov.br (`parcelar-imposto-mei`), PGMEI e Regularize (PGFN).
- **Pontos de entrada:** link "Parcelamento" no menu "Mais", atalho no resumo de atrasados em `/ano/{year}`, link "Ver como parcelar" na nota de atraso em `/ano/{year}/{month}` e popover sobre débito automático (opção até 10 dias antes do vencimento) na linha "Onde pagar".
- **Testes e capturas:** testes unitários (`InstallmentPlanTest`), feature (`InstallmentsTest`), E2E + Axe (`e2e/installments.spec.ts`) e capturas `parcelamento-light.png` e `parcelamento-mobile.png`.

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
