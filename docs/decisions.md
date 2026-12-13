# Decisões

## Referência (estrutura/clean code)

Referência lida (somente leitura): `/home/edson/Storage/Projetos/_padrao/ref/laravel__laravel/` (skeleton Laravel) para disciplina de estrutura/scripts/testes; `/home/edson/Storage/Projetos/thor` apenas para anatomia de CONTRIBUTING/SECURITY/README/CI (sem copiar texto, marca ou visual).

| Referência (repo) | O que espelhei | Onde no nosso código | Divergência e por quê |
|---|---|---|---|
| laravel/laravel `composer.json` (`setup`, `dev`, `test`) | Scripts de setup/dev/test padronizados | `composer.json` (`scripts.setup/dev/test`) | Mantive `setup` com `--ignore-scripts` no npm por segurança; adicionei `check` (pint --test + phpstan + test) que o skeleton não traz. |
| laravel/laravel `composer.json` (Pint em require-dev) | Pint como formatador/lint PHP em dev | `composer.json` (`require-dev.laravel/pint`, scripts `lint/format/format:check`) | Sem pacote de estilo próprio; usamos o preset padrão do Pint. |
| laravel/laravel `phpunit.xml` (suites Unit/Feature, SQLite :memory:, cache/queue/mail array) | Configuração de teste determinística e rápida | `phpunit.xml` (suites `tests/Unit` e `tests/Feature`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `CACHE_STORE=array`, `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=array`) | Adicionamos `DB_URL=` vazio para evitar herança de URL externa no teste. |
| laravel/laravel `tests/Feature` + `tests/Unit` com `TestCase` base | Separação de testes de domínio e de HTTP | `tests/Feature/*.php`, `tests/Unit/*.php`, `tests/TestCase.php` | Mantivemos testes unitários de domínio puros (calendário, feriados, limite) além do exemplo padrão. |
| laravel/laravel `.env.example` completo/comentado | Arquivo de ambiente exemplo com variáveis documentadas | `.env.example` (nome do app, locale pt_BR, mail/log, sessão/queue/database sqlite) | Adicionamos variáveis do produto (`DIA20_CNPJ_API_URL`) e defaults locais realistas. |
| laravel/laravel `.editorconfig` | Formatação de editor consistente | `.editorconfig` (utf-8, lf, 4 espaços, yaml 2) | Mantido igual ao espírito do skeleton; sem regra extra. |
| laravel/laravel estrutura `app/Http/Controllers`, `Requests`, `Models`, `routes/web.php` fina | Controllers finos, validação em Form Request, regra em Domain/Service, autorização em Policy | `app/Http/Controllers/*` (orquestra), `app/Http/Requests/*` (validação), `app/Domain/*` (regras), `app/Services/CnpjLookup.php` (integração), `app/Policies/*` (autorização), `routes/web.php` (declara rotas) | `routes/web.php` contém o cálculo do demo da landing (dados fictícios) para manter a página pública sem banco; regra de negócio real permanece em `app/Domain/Obligations/Calendar.php`. |
| laravel/laravel `package.json` com `build`/`dev` via Vite | Build de assets com Vite/Tailwind | `package.json` (`build`, `dev`) + `vite.config.js` | Adicionamos scripts `screenshots`, `test:e2e` e `check` para atender o gate do produto. |
| laravel/laravel convenção de nomes/pastas do framework | Nomes previsíveis (migrations, factories, policies, requests) | `database/migrations/*`, `database/factories/*`, `app/Policies/*Policy.php`, `app/Http/Requests/*Request.php` | Nenhum desvio de convenção; código de produção sem arquivo acima de 300 linhas (maior: `RevenueController` ~205 linhas). |

## Decisões de produto

- **Regra do dia sem expediente**: o Dia 20 mostra a data nominal (dia 20 / 31 de maio), o próximo dia útil e uma recomendação conservadora (pagar até o dia útil anterior). Não afirma prazo definitivo porque as fontes oficiais divergem. Fonte: `docs/SOURCES.md`/README.
- **Limite MEI**: R$ 81.000/ano; proporcional no ano de abertura (R$ 6.750/mês contado o mês de abertura); tolerância de 20% (R$ 97.200). O app sinaliza faixas, não calcula imposto nem desenquadramento automático.
- **CNPJ**: consulta pública via BrasilAPI (`DIA20_CNPJ_API_URL`), autenticada, com throttle e cache. Falha não bloqueia cadastro manual.
- **Segurança**: autenticação por sessão, autorização por Policy por dono do recurso, CSRF, rate limit em rotas sensíveis (login/registro/recuperação/consulta CNPJ), cabeçalhos de segurança.
- **Armazenamento**: SQLite local por padrão; sem fila/serviço externo obrigatório para rodar.

- **Interface enterprise (13/12/2026)**: fundo neutro, topo branco, Inter 13px e acento laranja escuro fino; regras de negócio, textos e valores intactos.
