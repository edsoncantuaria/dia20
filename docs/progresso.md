# Progresso — 0.2.0 (Faturamento + CNPJ)

Data: 2026-12-04.

## Entregue

- Consulta de CNPJ no onboarding: `App\Services\CnpjLookup` + `CnpjLookupUnavailable`, `CnpjController` (`GET /consulta/cnpj/{cnpj}`, autenticada, `throttle:cnpj` 20/min por usuário), config `dia20.cnpj_api_url` (`DIA20_CNPJ_API_URL`).
- Componente Alpine `cnpjLookup` em `resources/js/app.js`: busca com 14 dígitos, preenche nome do negócio quando vazio, mostra razão social/situação/cidade-UF em `aria-live`; falha mantém preenchimento manual.
- `public/sw.js` revisado (sem cache de resposta dinâmica) e versão do cache subida para `dia20-v2`.
- Domínio de faturamento: `App\Domain\Revenue\RevenueLimit` + `RevenueBand` (limite anual R$ 81.000,00; proporcional R$ 6.750,00/mês no ano de abertura; faixas <80%, 80–100%, >100–120%, >120%).
- Modelo `Revenue` (migration, factory, policy) com campos de atividade, nota, número da nota, documento do cliente e observação.
- Tela `/negocio/{business}/faturamento/{year}`: resumo, barra de progresso acessível, faixa honesta, resumo DASN-SIMEI, relatório mensal das receitas brutas, formulário, exclusão por modal do sistema, CSV e link externo para Emissor Nacional de NFS-e.
- Navegação "Faturamento" (sidebar/mobile) e linha discreta no Ano quando há faturamento.
- DemoSeeder com receitas fictícias do ano corrente (total R$ 24.000,00, abaixo de 80%).

## Qualidade (contagens reais)

- PHPUnit: 143 testes, 406 asserções, 0 falhas (`php artisan test --compact`).
- Playwright + axe: 58 testes, 0 falhas (`npx playwright test`), incluindo faturamento (1440/768/360, claro/escuro), fluxo de receita e onboarding com CNPJ mockado.
- Pint: passou (`./vendor/bin/pint --test`).
- Larastan: passou, nível 5 (`./vendor/bin/phpstan analyse --memory-limit=512M`).
- Build: ok (`npm run build`).

## Ajuste de robustez

- `e2e/flows.spec.ts`: o fluxo de marcar/desfazer passou de `/ano/2026/5` para `/ano/2026/12` porque o `DemoSeeder` marca como pagos os vencimentos anteriores ao mês retrasado; na data atual (2026-12-04) maio/2026 já vinha pago. Intenção do teste preservada.

## Pendências

- Lighthouse não medido nesta rodada.
- Dockerfile não construído.
- Envio real de e-mail depende de SMTP (testado com `Mail::fake`).
- Sem deploy/remote; aguarda decisão do Edson.
- Sem commit/push (conforme instrução).
