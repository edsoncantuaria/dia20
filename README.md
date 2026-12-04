# Dia 20

Aplicação web para o MEI acompanhar os prazos do DAS-MEI e da DASN-SIMEI.

O DAS-MEI vence todo dia 20, referente à competência do mês anterior. A DASN-SIMEI (declaração anual) vai até 31 de maio, referente ao ano-calendário anterior. O Dia 20 mostra esses prazos em um calendário anual, permite registrar pagamentos e envia lembretes por e-mail conforme a preferência do usuário.

## O que o Dia 20 faz

- Mostra os prazos do DAS-MEI e da DASN-SIMEI do MEI cadastrado, mês a mês.
- Destaca o dia 20 e indica quando a data cai em dia sem expediente, mostrando também o dia útil seguinte.
- Permite marcar pagamento (data e valor opcional) e desfazer o registro.
- Envia lembretes por e-mail (7 dias antes, 3 dias antes e/ou no dia).
- Exporta o ano em calendário (.ics) e planilha (CSV).
- Imprime uma folha de prazos do ano.
- Funciona como PWA (instalável, com página offline).

## O que o Dia 20 não faz

- Não calcula imposto.
- Não paga o DAS.
- Não integra com PGMEI ou Receita Federal.
- Não substitui o PGMEI nem um contador.

Quando o dia 20 cai em fim de semana ou feriado nacional, as fontes oficiais divergem sobre antecipar ou prorrogar. O Dia 20 mostra a data nominal e o dia útil seguinte, com recomendação conservadora: pagar até o dia útil anterior e confirmar no PGMEI.

## Requisitos

- PHP 8.5+
- Composer
- Node.js 20+ e npm
- Extensão SQLite do PHP

## Como rodar

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
npm run build
php artisan serve
```

Acesse `http://localhost:8000`.

Para desenvolvimento com recarregamento de assets:

```bash
npm run dev
php artisan serve
```

## Conta de demonstração (seed)

Após `php artisan db:seed`:

- E-mail: `demo@dia20.example`
- Senha: `senha-demo-1234`

Essa credencial é apenas para ambiente local de demonstração.

## Testes e qualidade

```bash
php artisan test --compact
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --memory-limit=512M
npm run build
```

Testes de navegador (Playwright + axe, Chrome headless):

```bash
npx playwright test
```

Os testes de navegador sobem um servidor próprio na porta `18020`, executam `migrate:fresh --seed` e validam landing, login, registro, recuperação, ano, mês, modal, conta, fluxo de pagamento/desfazer e recuperação de senha por link lido do log.

## Lembretes por e-mail

O comando abaixo envia os lembretes conforme as preferências de cada MEI:

```bash
php artisan dia20:lembretes
```

Em desenvolvimento, o envio usa `MAIL_MAILER=log` (o e-mail aparece em `storage/logs/laravel.log`). Em produção, configure um mailer real no `.env`.

## Fontes oficiais (consultadas em 2026-12-04)

- Portal do Simples Nacional / PGMEI — vencimento do DAS-MEI (dia 20 do mês seguinte à competência): https://www8.receita.fazenda.gov.br/SimplesNacional/
- gov.br / Receita Federal — DASN-SIMEI (declaração anual até 31 de maio): https://www.gov.br/empresas-e-negocios/pt-br/empreendedor
- Agência Sebrae — orientação sobre prazo do DAS-MEI e prorrogação em dia sem expediente: https://sebrae.com.br/

As regras de prazo podem mudar. O Dia 20 mostra datas nominais e orienta a confirmar no PGMEI.

## Aviso

O Dia 20 não substitui o PGMEI nem um contador. Confira sempre os prazos e a situação do seu MEI nos canais oficiais.

## Licença

MIT. Veja [LICENSE](LICENSE).
