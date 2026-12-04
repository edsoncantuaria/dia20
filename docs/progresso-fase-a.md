# Progresso — Fase A (backend, domínio e testes)

Data: 2026-12-04

## O que foi feito

- Configuração base: SQLite, fuso `America/Sao_Paulo`, locale `pt_BR` (arquivos de tradução em `lang/pt_BR`), `APP_NAME="Dia 20"`.
- Domínio puro em `App\Domain\Obligations\`:
  - `Easter` (algoritmo Meeus/Jones/Butcher), `Holidays` (feriados nacionais fixos + Sexta-feira Santa; Corpus Christi como ponto facultativo), `Calendar` (função pura), `Obligation` (imutável), `ObligationKind` (DAS/DASN), `ObligationStatus` e `ObligationStatusResolver`.
  - Cada obrigação traz tipo, competência, data nominal, `cai_em_dia_sem_expediente` e `proximo_dia_util`.
  - Regra: competência só a partir do mês de abertura; DASN só quando houve abertura no ano-calendário anterior.
- Eloquent: `User`, `Business` (CNPJ único por usuário), `Payment` (único por negócio/tipo/competência), `ReminderPreference`, `ReminderLog` (dedupe de lembretes).
- Validação de CNPJ com dígitos verificadores e rejeição de sequências repetidas (`App\Rules\Cnpj`), com normalização/formatação e máscara nas views.
- Auth próprio (sem starter kit): registro, login, logout, recuperação de senha real pelo broker do Laravel (token de uso único, expiração 60 min), alterar senha, apagar conta com confirmação de senha.
- Rate limit em login/registro/recuperação (5/min).
- Rotas e controllers com views Blade mínimas e funcionais: onboarding, ano (`/ano/{year}`), mês (`/ano/{year}/{month}`), marcar pago/desfazer, preferências de lembrete, exportação `.ics` e `.csv`, exportação JSON da conta, conta.
- Exportações:
  - ICS: `VCALENDAR` válido, uma `VEVENT` por obrigação, UID estável (`dia20-{business_id}-{kind}-{competence}@dia20`).
  - CSV: UTF-8 com BOM, separador `;`.
- Comando `dia20:lembretes` agendado diariamente às 08:00 (`America/Sao_Paulo`), envio por Mailable real conforme preferências (7d/3d/no dia), sem duplicar no mesmo dia (tabela `reminder_logs`).
- Middleware de cabeçalhos de segurança: CSP, X-Frame-Options, Referrer-Policy, Permissions-Policy, X-Content-Type-Options.
- Páginas de erro próprias em PT-BR: 403/404/419/429/500/503.
- PWA básico mínimo: `manifest.webmanifest`, `sw.js`, `icon.svg`.
- Seeder `DemoSeeder` com MEI fictício (CNPJ `11.222.333/0001-81`) e usuário `demo@dia20.example` (credencial só no README/seed).
- Políticas garantindo acesso apenas ao dono (`BusinessPolicy`, `PaymentPolicy`).

## Comandos

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

Testes e qualidade:

```bash
php artisan test --compact
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --memory-limit=512M
```

## Resultado real dos testes (executado nesta fase)

- `php artisan test --compact`: **113 testes passaram**, **340 assertions** (0 falhas).
- `./vendor/bin/pint --test`: passou.
- `./vendor/bin/phpstan analyse --memory-limit=512M`: passou (nível 5, 0 erros).

## Observações honestas

- As views são mínimas/funcionais (sem o design final do Stitch). O layout atual é propositalmente simples.
- A confirmação de exclusão de conta usa `<dialog>` (modal nativo acessível, sem `alert/confirm/prompt`). Outras confirmações (ex.: desfazer pagamento) ainda são formulários diretos; na Fase B devem virar modais do sistema conforme a especificação.
- O valor pago no formulário do mês está em centavos (campo bruto) para manter a fase A simples; a UI final deve tratar máscara/formato BRL.
- O lembrete por e-mail usa `MAIL_MAILER=log` em dev; não há envio real no CI.

## O que falta para a Fase B

- UI final conforme `design/design-system.md` (papel/ledger, Newsreader/Inter/JetBrains Mono, grade hairline, carimbos, dark mode, responsivo).
- Landing pública com composição própria (calendário protagonista) e seção "o que o Dia 20 não faz" no layout final.
- Modais acessíveis do sistema para todas as confirmações (alertdialog, foco preso, Esc) com estilo final.
- PWA completo (ícones PNG, experiência offline mais cuidada) e logo final claro/escuro + OG.
- Tela/fluxo de onboarding e conta com acabamento visual.
- Impressão (CSS de impressão "folha de prazos do ano").
- Testes de navegador (Playwright + axe) em 1440/768/360, claro e escuro, sem rolagem horizontal.
- Ajustes de acessibilidade fina (foco visível conforme design, navegação por teclado nos componentes finais).
- README/CHANGELOG/docs/revisao finais e Dockerfile enxuto.
