# Contribuindo com o Dia 20

Obrigado por contribuir. Este guia é para você ir do clone até um pull request sem depender de ninguém.

Idioma: código, commits e documentação técnica em inglês ou português de forma consistente; issues e PRs em português ou inglês são bem-vindos.

## Antes de codar

- Para mudança maior que correção pontual, abra uma issue descrevendo o problema e o fluxo afetado.
- Para bugs, inclua passos para reproduzir, comportamento esperado e ambiente.

## Setup

Pré-requisitos:

- PHP 8.4+ (o projeto declara ^8.3, CI usa 8.4)
- Composer
- Node.js 20+ e npm
- Extensão SQLite do PHP

```bash
git clone <este-repositorio>
cd dia20
composer setup
php artisan serve
```

O comando `composer setup` instala dependências PHP, cria `.env`, gera a chave, roda migrations e faz o build dos assets.

Para desenvolvimento com hot reload dos assets:

```bash
npm run dev
php artisan serve
```

## Verificando sua mudança

Rode o gate completo antes de abrir PR:

```bash
composer check
npm run build
```

`composer check` executa, nesta ordem: `pint --test`, `phpstan analyse` e `php artisan test`.

Testes de navegador (exigem Chrome/Chromium):

```bash
npm run test:e2e
```

## Como o projeto é organizado

```text
app/
  Domain/          Regras de negócio puras (calendário, obrigações, faturamento)
  Http/Controllers Controladores finos (orquestram request/response)
  Http/Requests    Validação de entrada
  Models/          Modelos Eloquent
  Policies/        Autorização por dono
  Rules/           Regras de validação reutilizáveis (CPF/CNPJ)
  Services/        Integrações externas (consulta CNPJ)
resources/views/   Blade + Alpine.js
routes/web.php     Rotas
tests/Unit/        Testes de domínio/serviços
tests/Feature/     Testes HTTP e de integração
e2e/               Testes Playwright (UI, fluxos, acessibilidade)
docs/              Decisões, revisão e fontes
```

## Regras da casa

- Validação no servidor é a autoridade; validação no cliente é conveniência.
- Regras de negócio ficam em `app/Domain` ou serviços; controllers não calculam regra fiscal/prazo.
- Autorização por Policy (`$this->authorize(...)`) em toda ação sobre recurso do usuário.
- Não silencie erros. Mensagens ao usuário devem ser claras e em português.
- Não adicione dependência sem necessidade real.
- Mudança de comportamento vem com teste (positivo, negativo e borda quando fizer sentido).

## Commits e pull requests

- Branch a partir de `main`: `fix/descricao-curta` ou `feat/descricao-curta`.
- Commits curtos, no imperativo, descrevendo o porquê.
- No PR, descreva o que mudou e como testar; cole a saída de `composer check`.

## Depois do PR

O CI roda `composer check` e `npm run build`. Revisão pode pedir ajustes de clareza, teste ou escopo.
