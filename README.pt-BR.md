<a id="readme-top"></a>

<div align="center">

<img src="public/favicon.svg" alt="Dia 20" width="120">

# Dia 20

Calendário de prazos do MEI. O DAS vence todo dia 20. A DASN-SIMEI vai até 31 de maio.

Para MEI que quer ver o ano numa folha só, registrar pagamento e não depender da memória. Não calcula imposto, não paga guia e não integra com sistemas do governo.

**Idioma:** [English](README.md) · **Português (BR)**

[Quickstart](#quickstart) · [O que é](#o-que-é) · [O que não é](#o-que-não-é) · [Como testar](#como-testar) · [Licença](#licença)

![License: MIT](https://img.shields.io/badge/license-MIT-2f6f4e)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-4F5B93)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20)
![Tests](https://img.shields.io/badge/testes-143_passando-2f6f4e)

</div>

> [!IMPORTANT]
> O Dia 20 é uma ferramenta de organização local. Ele **não substitui o PGMEI nem um contador**. As datas são calculadas a partir de regras públicas, mas a confirmação do prazo e do pagamento deve ser feita nos canais oficiais.

<p align="center">
  <img src="docs/assets/preview.gif" alt="Fluxo do Dia 20: landing, login, calendário do ano, marcação de pagamento e faturamento" width="760">
</p>

## Links rápidos

- [Demonstração](#demonstração)
- [O que valida](#o-que-valida)
- [Capturas](#capturas)
- [Decisões](#decisões)
- [FAQ](#faq)
- [Privacidade](docs/privacy.md)
- [Fontes oficiais](docs/SOURCES.md)

## O que é

O Dia 20 é uma aplicação web para o Microempreendedor Individual (MEI) acompanhar os prazos do DAS-MEI e da DASN-SIMEI. Ele calcula as competências do ano a partir da data de abertura do MEI, mostra a data nominal de vencimento (dia 20 para o DAS mensal; 31 de maio para a declaração anual) e indica quando o prazo cai em dia sem expediente.

O produto foi desenhado para ser honesto sobre o que sabe e o que não sabe. Quando o dia 20 cai em fim de semana ou feriado nacional, as fontes oficiais divergem sobre antecipar ou prorrogar; o Dia 20 mostra a data nominal e o dia útil seguinte, com recomendação conservadora (pagar até o dia útil anterior e confirmar no PGMEI).

Além do calendário, o Dia 20 permite registrar pagamentos, acompanhar a receita bruta mensal contra o limite anual do MEI e exportar o ano em calendário (.ics) e planilha (CSV).

## O que não é

- Não calcula imposto.
- Não paga o DAS.
- Não integra com PGMEI ou Receita Federal.
- Não emite nota fiscal.
- Não calcula imposto sobre excesso de faturamento nem orienta decisão contábil.
- Não substitui o PGMEI nem um contador.

## Quickstart

```bash
composer setup
php artisan serve
```

`composer setup` instala dependências PHP, cria `.env`, gera a chave, roda migrations e faz o build dos assets.

Saída esperada (trecho real de `php artisan migrate:fresh --seed --force`):

```text
INFO  Preparing database.
Creating migration table ................................ 21ms DONE

INFO  Running migrations.
0001_01_01_000000_create_users_table .................... 1ms DONE
0001_01_01_000001_create_cache_table .................... 1ms DONE
0001_01_01_000002_create_jobs_table .................... 1ms DONE
2026_12_04_000001_create_businesses_table ............... 2ms DONE
2026_12_04_000002_create_payments_table ................. 1ms DONE
2026_12_04_000003_create_reminder_preferences_table ..... 1ms DONE
2026_12_04_000004_create_reminder_logs_table ........... 1ms DONE
2026_12_04_170129_create_revenues_table ................. 1ms DONE

INFO  Seeding database.
Database\Seeders\DemoSeeder ........................... RUNNING
Database\Seeders\DemoSeeder ....................... 205 ms DONE
```

Abra `http://localhost:8000`.

Credencial de demonstração (criada pelo seed, apenas ambiente local): e-mail `demo@dia20.example` / senha `senha-demo-1234`.

## Demonstração

A landing page (`/`) mostra um calendário de exemplo com dados fictícios e explica o produto. A área autenticada mostra o ano do MEI cadastrado, o mês, o registro de pagamento, o faturamento e os lembretes.

## Recursos

| Recurso | O que você pode verificar |
|---|---|
| Calendário anual | DAS-MEI (dia 20) e DASN-SIMEI (31/mai) calculados por competência a partir da abertura do MEI |
| Dia sem expediente | Data nominal + próximo dia útil + recomendação conservadora quando cai em fim de semana/feriado |
| Pagamento | Marcar como pago (data/valor opcional) e desfazer; status pago/em aberto/vence em 7 dias/atrasado |
| Faturamento | Receita bruta mensal, total anual, faixas 80%/limite/20% de tolerância, limite proporcional no ano de abertura |
| Lembretes | Preferência por 7 dias antes, 3 dias antes e/ou no dia; comando `dia20:lembretes` |
| Exportação | .ics (calendário), CSV de prazos, CSV de faturamento, impressão da folha |
| CNPJ | Consulta opcional na BrasilAPI para preencher nome do negócio no cadastro |
| Conta | Alterar senha, exportar dados, excluir conta |

## O que valida

Validação no servidor é a autoridade; o cliente apenas antecipa o erro. Cada regra abaixo tem teste automatizado.

| Validação | Regra | Teste |
|---|---|---|
| CNPJ do MEI | Dígitos verificadores válidos; único por usuário; normalizado (só dígitos) | [`tests/Unit/CnpjRuleTest.php`](tests/Unit/CnpjRuleTest.php), [`tests/Feature/BusinessTest.php`](tests/Feature/BusinessTest.php) |
| Data de abertura | Obrigatória, data válida, não pode ser no futuro | [`tests/Feature/BusinessTest.php`](tests/Feature/BusinessTest.php) |
| Competência e vencimento (DAS) | DAS vence dia 20 do mês seguinte à competência; competência anterior à abertura não é gerada | [`tests/Unit/CalendarTest.php`](tests/Unit/CalendarTest.php) |
| Dia útil / feriados | Fim de semana e feriado nacional movem para "próximo dia útil" (exibição); Carnaval/Corpus Christi não são tratados como feriado nacional | [`tests/Unit/HolidaysTest.php`](tests/Unit/HolidaysTest.php), [`tests/Unit/CalendarTest.php`](tests/Unit/CalendarTest.php) |
| Pagamento duplicado | Mesma obrigação (negócio+tipo+competência) não pode ser paga duas vezes | [`tests/Feature/PaymentTest.php`](tests/Feature/PaymentTest.php) |
| Pagamento (campos) | Data obrigatória e não futura; valor opcional entre 0 e 100.000.000 centavos; observação limitada | [`tests/Feature/PaymentTest.php`](tests/Feature/PaymentTest.php) |
| Receita > 0 | Valor da receita obrigatório, inteiro, mínimo 1 centavo e máximo 100.000.000 centavos | [`tests/Feature/RevenueTest.php`](tests/Feature/RevenueTest.php) |
| CPF/CNPJ do cliente (receita) | Opcional; quando informado, aceita CPF (11) ou CNPJ (14) com dígitos válidos | [`tests/Unit/CpfOrCnpjRuleTest.php`](tests/Unit/CpfOrCnpjRuleTest.php), [`tests/Feature/RevenueTest.php`](tests/Feature/RevenueTest.php) |
| Limite proporcional (ano de abertura) | R$ 6.750 por mês contado o mês de abertura; ano anterior a abertura = zero | [`tests/Unit/RevenueLimitTest.php`](tests/Unit/RevenueLimitTest.php) |
| Faixas de excesso | 80% = atenção; >100% até 120% = excesso tolerado; >120% = acima da tolerância | [`tests/Unit/RevenueLimitTest.php`](tests/Unit/RevenueLimitTest.php), [`tests/Feature/RevenueTest.php`](tests/Feature/RevenueTest.php) |
| Autenticação | Registro exige senha forte (mín. 10) e confirmação; login com credencial inválida falha; rate limit no login | [`tests/Feature/Auth/RegisterTest.php`](tests/Feature/Auth/RegisterTest.php), [`tests/Feature/Auth/LoginTest.php`](tests/Feature/Auth/LoginTest.php) |
| Autorização (dono) | Usuário não acessa/exporta/modifica negócio, pagamento ou receita de outro usuário (404/403) | [`tests/Feature/AuthorizationTest.php`](tests/Feature/AuthorizationTest.php), [`tests/Feature/RevenueTest.php`](tests/Feature/RevenueTest.php) |
| Exportações | CSV com BOM + `;` e cabeçalho; ICS com eventos/UID estável; exportação exige dono | [`tests/Feature/ExportTest.php`](tests/Feature/ExportTest.php), [`tests/Feature/RevenueTest.php`](tests/Feature/RevenueTest.php) |

## Capturas

Geradas por `npm run screenshots` (Playwright + ffmpeg). Dados fictícios (seed de demonstração).

### Claro

| Superfície | Captura |
|---|---|
| Landing | ![Landing (claro)](docs/screenshots/landing-light.png) |
| Ano | ![Ano (claro)](docs/screenshots/ano-light.png) |
| Mês | ![Mês (claro)](docs/screenshots/mes-light.png) |
| Pagamento (modal) | ![Modal de pagamento (claro)](docs/screenshots/modal-pagamento-light.png) |
| Faturamento | ![Faturamento (claro)](docs/screenshots/faturamento-light.png) |
| Conta | ![Conta (claro)](docs/screenshots/conta-light.png) |
| Login | ![Login (claro)](docs/screenshots/login-light.png) |

### Escuro

| Superfície | Captura |
|---|---|
| Landing | ![Landing (escuro)](docs/screenshots/landing-dark.png) |
| Ano | ![Ano (escuro)](docs/screenshots/ano-dark.png) |
| Mês | ![Mês (escuro)](docs/screenshots/mes-dark.png) |
| Faturamento | ![Faturamento (escuro)](docs/screenshots/faturamento-dark.png) |

Mais capturas em [`docs/screenshots/`](docs/screenshots/).

## Requisitos

- PHP 8.3+ (testado com 8.5)
- Composer
- Node.js 20+ e npm
- Extensão SQLite do PHP

## Instalação

```bash
git clone <este-repositorio>
cd dia20
composer setup
```

Para rodar em desenvolvimento (assets com hot reload):

```bash
npm run dev
php artisan serve
```

## Como testar

O mesmo gate do CI:

```bash
composer check
npm run build
```

`composer check` executa: `pint --test`, `phpstan analyse --memory-limit=512M` e `php artisan test`.

Testes de navegador (Playwright, Chrome headless, porta 18020):

```bash
npm run test:e2e
```

## Decisões

Estrutura do código (mapa de pastas):

| Pasta | Responsabilidade |
|---|---|
| `app/Domain/Obligations` | Regras puras de calendário, feriados, status e tipos de obrigação |
| `app/Domain/Revenue` | Limite anual do MEI, faixas e tipos de receita |
| `app/Http/Controllers` | Orquestração HTTP (finos) |
| `app/Http/Requests` | Validação de entrada |
| `app/Models` | Eloquent (User, Business, Payment, Revenue, Reminder*) |
| `app/Policies` | Autorização por dono do recurso |
| `app/Rules` | Validação de CPF/CNPJ |
| `app/Services` | Consulta CNPJ (BrasilAPI) |
| `resources/views` | Blade + Alpine.js (interface em português) |
| `tests/Unit` | Domínio/serviços puros |
| `tests/Feature` | HTTP, auth, autorização, exportação, lembretes |
| `e2e` | Playwright + axe (UI, fluxos, acessibilidade) |

Decisões detalhadas e rastreabilidade da referência: [`docs/decisions.md`](docs/decisions.md).

## i18n

A interface do produto é em português (pt-BR), público-alvo Brasil/MEI. O README existe em inglês (resumo) e português (completo). Não há i18n de runtime além de pt-BR.

## FAQ

**O Dia 20 paga o DAS?**
Não. Ele organiza prazos e registra o pagamento que você informou. O pagamento é feito no PGMEI.

**Quando o dia 20 cai no fim de semana, o prazo antecipa ou prorroga?**
As fontes oficiais divergem. O Dia 20 mostra a data nominal e o próximo dia útil e recomenda pagar até o dia útil anterior, confirmando no PGMEI.

**O limite de faturamento é calculado automaticamente pelo governo?**
O app apenas calcula faixas de referência (80%, 100%, 120%) sobre a receita que você lançou. Não calcula imposto sobre excesso nem desenquadramento.

**A consulta de CNPJ envia dados sozinha?**
Não. Ela só acontece quando você clica em "Buscar CNPJ" no cadastro.

## Limitações conhecidas

- Lembretes por e-mail dependem de mailer configurado no `.env` (em dev, vão para o log).
- Feriados nacionais fixos e móveis (Páscoa/Corpus Christi/Carnaval/Sexta-feira Santa) cobertos; feriados municipais não são considerados.
- O envio real de e-mail não é testado de ponta a ponta (apenas com `Mail::fake`).

## Roadmap

- [x] Calendário DAS-MEI e DASN-SIMEI com regra de dia útil
- [x] Registro de pagamento e desfazer
- [x] Faturamento com limite proporcional e faixas
- [x] Lembretes por e-mail (preferências + comando)
- [x] Exportação .ics/CSV e impressão
- [x] Consulta CNPJ (BrasilAPI)
- [ ] Feriados municipais (configuráveis)
- [ ] Notificação in-app / push (PWA)
- [ ] Importação de comprovante

## Contribuindo

Veja [CONTRIBUTING.md](CONTRIBUTING.md). Resumo: clone, `composer setup`, rode `composer check && npm run build`, abra PR.

## Licença

MIT. Veja [LICENSE](LICENSE).

## Privacidade

Veja [docs/privacy.md](docs/privacy.md). Dados ficam no banco local; consulta CNPJ só sob ação do usuário.

## Fontes

Veja [docs/SOURCES.md](docs/SOURCES.md).

---

Feito por [Edson Cazarin](https://edsondev.com.br).
