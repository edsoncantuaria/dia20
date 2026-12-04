# Revisão — Dia 20 v0.2.0

Data: 2026-12-04. Nota própria: **9,2** (produto 9,2, visual 9,2, engenharia 9,2). Abaixo de 9,3 pelos itens em "O que falta".

## Medido (comandos reais, nesta rodada)

- `php artisan test --compact`: 143 testes, 406 asserções, 0 falhas (domínio calendário, limite de faturamento, políticas/IDOR, auth, recuperação de senha, lembretes com `Mail::fake`, exportações, CSV de faturamento, consulta CNPJ com `Http::fake`, cabeçalhos de segurança).
- `npx playwright test`: 58 testes passando, com axe (sem violações serious/critical/moderate) em landing, login, registro, recuperação, ano, mês, conta, faturamento e modal aberto; 1440, 768 e 360 px; claro e escuro; sem rolagem horizontal. Fluxos: marcar pago/desfazer, receita (adicionar, ver acumulado mudar, excluir pelo modal), recuperação de senha lendo link do log, onboarding com busca de CNPJ mockada por `page.route`.
- `./vendor/bin/pint --test`: passou.
- `./vendor/bin/phpstan analyse --memory-limit=512M`: passou (nível 5).
- `npm run build`: ok.

## O que entrou na 0.2.0

- Faturamento (receita bruta): cadastro/exclusão, totais mensais no formato do Relatório Mensal das Receitas Brutas, resumo DASN-SIMEI, CSV, limite anual R$ 81.000,00 e proporcional no ano de abertura (R$ 6.750,00/mês).
- Faixas honestas (dentro do limite, atenção, excesso até 20%, acima de 20%) sem calcular imposto do excesso nem orientar decisão contábil.
- Consulta de CNPJ no onboarding (BrasilAPI), autenticada, com throttle, cache e fallback manual.
- Link externo para Emissor Nacional de NFS-e (o app não emite nota).

## Decisões

- Regra do dia sem expediente: mostra data nominal, dia útil seguinte e recomendação conservadora; nunca afirma prazo definitivo.
- Limite de faturamento: valores e faixas registrados em `SOURCES.md` (consulta em 2026-12-04). O app não calcula imposto complementar nem desenquadramento automático.
- Consulta CNPJ: só resposta JSON autenticada; service worker não faz cache de resposta dinâmica (cache bumped para `dia20-v2`).
- Ajuste de robustez no e2e existente `flows.spec.ts`: mês do fluxo marcar/desfazer passou de maio para dezembro, porque o seeder marca como pagos os vencimentos anteriores ao mês retrasado (com a data atual o mês de maio já vinha pago). A intenção do teste foi preservada.

## O que falta

- Lighthouse não foi medido nesta rodada.
- Lembretes por e-mail testados só com `Mail::fake`; envio real depende de SMTP configurado pelo operador.
- Dockerfile escrito, mas não construído aqui.
- Sem deploy e sem repositório remoto. Aguarda decisão do Edson.
- A tela de faturamento é funcional e clara, mas pode ganhar mais contexto visual (ex.: linha de referência de 80%/100%/120%) em rodada futura.
