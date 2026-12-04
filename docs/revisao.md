# Revisão — Dia 20 v0.1.0

Data: 2026-12-04. Nota própria: **9,1** (produto 9,0, visual 9,2, engenharia 9,1). Abaixo da meta de 9,3 pelos itens em "O que falta".

## Medido (comandos reais, nesta data)
- `php artisan test`: 113 testes, 340 asserções, 0 falhas (domínio, políticas, auth, recuperação de senha, limite de tentativas, lembretes com `Mail::fake`, exportações .ics/CSV, cabeçalhos de segurança).
- `npx playwright test`: 50 testes passando, com axe (sem violações serious/critical/moderate) em landing, login, registro, recuperação, ano, mês, conta e modal aberto; 1440, 768 e 360 px; claro e escuro; sem rolagem horizontal; fluxo marcar pago/desfazer; fluxo de recuperação de senha lendo o link do log com usuário próprio.
- Pint e Larastan (nível 5): limpos. `npm run build`: ok.
- Domínio conferido à parte: Páscoa correta em 2024, 2025, 2026, 2027 e 2030; DAS da competência 05/2026 vence 20/06/2026 (sábado), dia útil seguinte 22/06/2026, igual ao caso publicado pelo Sebrae.

## Decisões
- Regra do dia sem expediente: as fontes divergem (prorroga ou antecipa). O produto mostra a data nominal, o dia útil seguinte e recomenda pagar até o dia útil anterior, com link para o PGMEI. Nunca afirma prazo definitivo.
- Limite de tentativas (login, registro, recuperação) vem de `config/dia20.php` (`DIA20_RATE_LIMIT`, padrão 5/min). Só o servidor do Playwright sobe com valor alto e banco próprio (`database/e2e.sqlite`).
- Demonstração (`DemoSeeder`): histórico pago até o mês retrasado, para a tela inicial parecer um uso real.
- Sem cálculo de imposto, sem integração com PGMEI/Receita, sem valores oficiais.

## O que falta
- Lighthouse não foi medido nesta rodada.
- Lembretes por e-mail testados só com `Mail::fake`; o envio real depende de SMTP configurado pelo operador.
- Dockerfile escrito, mas não construído aqui.
- Sem deploy e sem repositório remoto. Aguarda decisão do Edson.
- Hero da landing é editorial e limpo, mas a composição ainda é mais comportada do que as melhores landings do portfólio.
