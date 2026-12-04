# Dia 20

App web brasileiro (PT-BR) para o MEI acompanhar o DAS mensal e a DASN-SIMEI.

> O Dia 20 não substitui o PGMEI nem um contador. Confira sempre no portal oficial.

## Stack

- Laravel 13 / PHP 8.5
- SQLite
- Blade
- PHPUnit, Pint, Larastan

## Instalação

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan db:seed
php artisan serve
```

Acesse: http://localhost:8000

## Demo (seed)

O seed cria um usuário de demonstração local:

- E-mail: `demo@dia20.example`
- Senha: `senha-demo-1234`

Essas credenciais são apenas para ambiente local/demo.

## Testes e qualidade

```bash
php artisan test --compact
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --memory-limit=512M
```

## Lembretes

Comando agendado (08:00, America/Sao_Paulo):

```bash
php artisan dia20:lembretes
```

Em desenvolvimento, o envio de e-mail usa `MAIL_MAILER=log`.

## Fontes

Ver `SOURCES.md` (consultadas em 2026-12-04).

## Licença

MIT (ver `LICENSE`).
