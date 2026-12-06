<a id="readme-top"></a>

<div align="center">

<img src="public/favicon.svg" alt="Dia 20" width="120">

# Dia 20

A calendar for Brazilian MEI tax deadlines. DAS-MEI is due on the 20th. DASN-SIMEI is due by May 31.

For MEI owners who want the whole year on one sheet, payment tracking, and reminders. It does not calculate taxes, does not pay the DAS, and does not integrate with government systems.

**Language:** **English** · [Português (BR)](README.pt-BR.md)

[Quickstart](#quickstart) · [What it is](#what-it-is) · [How to test](#how-to-test) · [License](#license)

![License: MIT](https://img.shields.io/badge/license-MIT-2f6f4e)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-4F5B93)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20)

</div>

> [!IMPORTANT]
> Dia 20 is a local organization tool. It **does not replace PGMEI or an accountant**. Confirm deadlines and payments through official channels.

<p align="center">
  <img src="docs/assets/preview.gif" alt="Dia 20 flow: landing, login, year calendar, payment marking and revenue tracking" width="760">
</p>

## What it is

Dia 20 is a web app that calculates MEI obligations for the year based on the business opening date. It shows the nominal due date, flags non-business days (weekends/holidays) with the next business day, lets you record payments and monthly gross revenue, and exports the year as `.ics` or CSV.

Full product details, validation table, screenshots and FAQ: **[README.pt-BR.md](README.pt-BR.md)**.

## Quickstart

```bash
composer setup
php artisan serve
```

Open `http://localhost:8000`. Demo credentials (local seed only): `demo@dia20.example` / `senha-demo-1234`.

Expected output of `composer check`:

```text
{"tool":"pint","result":"passed"}
{"tool":"phpstan","result":"passed","errors":0}
{"tool":"phpunit","result":"passed","tests":143,"passed":143,"assertions":406,...}
```

## Run as a demo (Docker)

Production image, port 3000, SQLite in a volume at `/data`:

```sh
docker build -t edsondev-demo-dia20 .
docker run -d --name edsondev-demo-dia20 -p 3000:3000 \
  -e APP_URL=https://dia20.edsondev.com.br -e TRUSTED_PROXIES='*' \
  -e DIA20_SEED_DEMO=true -e DEMO_RESET_HOURS=6 -m 192m -v dia20_data:/data edsondev-demo-dia20
```

On the first boot the entrypoint generates a random `APP_KEY` persisted in the volume (`/data/app_key.txt`, never
committed), runs the migrations and, with `DIA20_SEED_DEMO=true`, the existing `DemoSeeder` (login `demo@dia20.example` /
`senha-demo-1234`). Every `DEMO_RESET_HOURS` hours (default 6; `0` disables it) the database is recreated with
`migrate:fresh --seed` without stopping the container. Health check: `GET /health` (also used by the Docker `HEALTHCHECK`).

## What it validates

- **Obligations and limits**: due-date rules (`tests/Unit/Domain/Obligations`) and the annual revenue limit (`tests/Unit/Domain/RevenueLimitTest.php`), plus revenue entries and totals in feature tests.
- **Brazilian documents**: CNPJ validation and lookup handling (`tests/Unit/Rules/CnpjTest.php`, `tests/Feature/CnpjLookupTest.php`).
- **Reminders and exports**: the reminder command and CSV/ICS exports are covered by feature tests.
- **Security**: response headers, auth flows and error pages.
- **Interface and landing**: Playwright with axe, computed contrast, reveal-on-scroll and calendar signature with reduced-motion support (`e2e/landing.spec.ts`).

## How to test

```bash
composer check
npm run build
```

`composer check` runs `pint --test`, `phpstan analyse` and `php artisan test` (same gate as CI).

## License

MIT. See [LICENSE](LICENSE).

---

Made by [Edson Cazarin](https://edsondev.com.br).
