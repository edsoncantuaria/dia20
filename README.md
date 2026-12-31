<a id="readme-top"></a>

<div align="center">

<img src="public/favicon.svg" alt="Dia 20" width="120">

# Dia 20

A deadline sheet for Brazilian MEI owners. DAS-MEI is due on the 20th. DASN-SIMEI is due by May 31.

Stone-and-brick interface (background `#F6F3EE`, brick red `#8C3A12` as the single action colour, Young Serif display, IBM Plex Mono dates, a monumental brick-red poster with a giant 20 and an interactive 12-month ruler on the landing) with no monthly calendar grid: the next DAS first, a clickable 12-month ruler, paid months folded, custom comboboxes, export in a menu, actionable toast, neutral copy with no first person, the 12-month list, payment tracking, overdue DAS installment simulator, revenue ceiling meter, cashflow, DASN, NFS-e log, documents, PDF reports, credit simulator, and IRPF simulation. It does not calculate official taxes, does not pay the DAS, and does not integrate with government systems.

**Language:** **English** · [Português (BR)](README.pt-BR.md)

[Quickstart](#quickstart) · [What it is](#what-it-is) · [How to test](#how-to-test) · [License](#license)

![License: MIT](https://img.shields.io/badge/license-MIT-8C3A12)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-4F5B93)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20)

</div>

> [!IMPORTANT]
> Dia 20 is a local organization tool. It **does not replace PGMEI or an accountant**. Confirm deadlines and payments through official channels.

<p align="center">
  <img src="docs/assets/preview.gif" alt="Dia 20 v3 flow: landing, login, 12-month DAS list, shifted due date card, revenue meter, cashflow, and IRPF simulation" width="760">
</p>

## What it is

Dia 20 calculates MEI obligations for the year based on the business opening date, shows nominal and shifted business-day due dates (e.g. `20 → 22`), tracks payments, lists overdue DAS guides with an installment simulator (`/negocio/{business}/parcelamento`), monitors monthly gross revenue against the R$ 81,000 MEI limit (with 80% / 100% / 120% alerts), records cashflow (income and expenses), organizes DASN-SIMEI (May 31) and IRPF (May 29, 2026) checklists, organizes issued NFS-e XML files (National and ABRASF layouts, "review" state for unparseable files, search, detail with taker and ISS, monthly totals linked to revenue; synthetic fixtures in `fixtures/nfse/`, limits in `LEGAL.md`), checks any CNPJ (status, main/secondary CNAE, opening date, MEI/Simples flags via the public BrasilAPI with 24h cache and session-only history), and exports `.ics`, `.csv`, JSON, and PDF reports.

### Overdue DAS installment rules (official reference)

Overdue MEI debts declared via DASN (and not yet enrolled in Dívida Ativa da União) can be parceled with Receita Federal in up to 60 installments with a R$ 50.00 minimum installment (IN RFB nº 1.508/2014; 1st installment validates the plan; missing 3 installments or the last one cancels it; 1 negotiation per calendar year). Dia 20 simulates nominal values only — fines (0.33%/day up to 20%) and Selic interest are calculated exclusively on the official portal: [gov.br/pt-br/servicos/parcelar-imposto-mei](https://www.gov.br/pt-br/servicos/parcelar-imposto-mei) (or [Regularize/PGFN](https://www.regularize.pgfn.gov.br) once in Dívida Ativa).

Full product details, validation table, screenshots and FAQ: **[README.pt-BR.md](README.pt-BR.md)**.

## Quickstart

**Upgrading an existing installation:** run `php artisan migrate --force`. The migration `database/migrations/2026_12_30_000001_add_locale_to_users_table.php` adds `users.locale` and keeps existing accounts in Portuguese. Set `APP_LOCALE=en` and `APP_FALLBACK_LOCALE=en` for English as the default for new visitors.

```bash
composer setup
php artisan serve
```

Open `http://localhost:8000`. Demo credentials (local seed only): `demo@dia20.example` / `senha-demo-1234`.

Expected output of `composer check`:

```text
{"tool":"pint","result":"passed"}
{"tool":"phpstan","result":"passed","errors":0}
{"tool":"phpunit","result":"passed","tests":156,"passed":156,"assertions":473,...}
```

## What it validates

- **Obligations and limits**: due-date rules (`tests/Unit/Domain/Obligations`) and the annual revenue limit (`tests/Unit/Domain/RevenueLimitTest.php`), plus monthly revenue sync and detailed entries (`tests/Feature/RevenueTest.php`).
- **NFS-e organizer**: National/ABRASF XML parser with synthetic fixtures (3 valid, 1 invalid landing in "review"), hash dedupe, taker/ISS extraction, search/detail and revenue linking without duplicates (`tests/Unit/NfseXmlParserTest.php`, `tests/Feature/NfseOrganizerTest.php`).
- **Cashflow and v3 screens**: expenses CRUD, quick revenues, DASN May 31 rule, NFS-e log, documents, server-generated PDF binaries (`%PDF-1.4`), credit simulator, and IRPF simulation (`tests/Feature/FinancialTest.php`, `tests/Feature/V3ScreensTest.php`).
- **Brazilian documents**: CNPJ validation and lookup handling (`tests/Unit/Rules/CnpjTest.php`, `tests/Feature/CnpjLookupTest.php`).
- **Reminders and exports**: reminder command, DASN/eSocial preferences, and `.ics`/`.csv`/JSON/PDF exports (`tests/Feature/SendRemindersCommandTest.php`, `tests/Feature/ExportTest.php`, `tests/Feature/PreferencesAndAccountTest.php`).
- **Security**: CSP and security headers, auth flows, authorization policies, and error pages.
- **Interface and accessibility**: 81 Playwright E2E + strict Axe tests across light/dark themes and `360px`/`390px`/`768px`/`1440px` viewports (`e2e/`).

## How to test

```bash
composer check
npm run build
npx playwright test
```

`composer check` runs `pint --test`, `phpstan analyse` and `php artisan test` (same gate as CI).

## License

MIT. See [LICENSE](LICENSE).

---

Made by [Edson Cazarin](https://edsondev.com.br).
