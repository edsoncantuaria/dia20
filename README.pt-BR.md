<a id="readme-top"></a>

<div align="center">

<img src="public/favicon.svg" alt="Dia 20" width="120">

# Dia 20

Ficha de vencimento do MEI. O DAS vence todo dia 20. A DASN-SIMEI tem prazo oficial em 31 de maio.

Para o MEI que precisa de quatro respostas rápidas: o que vence agora, quanto falta, está pago ou atrasado, e quanto falta pro teto. Sem grade de calendário mensal, sem texto longo inline, sem calcular imposto fora do PGMEI.

**Idioma:** [English](README.md) · **Português (BR)**

[Quickstart](#quickstart) · [O que é](#o-que-é) · [O que não é](#o-que-não-é) · [Como testar](#como-testar) · [Licença](#licença)

![License: MIT](https://img.shields.io/badge/license-MIT-8C3A12)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-4F5B93)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20)
![Tests](https://img.shields.io/badge/PHPUnit-156_passando-1A1817)
![E2E](https://img.shields.io/badge/Playwright-81_passando-7E2231)

</div>

> [!IMPORTANT]
> O Dia 20 é uma ferramenta de organização local. Ele **não substitui o PGMEI nem um contador**. As datas são calculadas a partir de regras públicas, mas a confirmação do prazo e do pagamento deve ser feita nos canais oficiais.

<p align="center">
  <img src="docs/assets/preview.gif" alt="Fluxo do Dia 20: landing, login, lista do ano, ficha do mês, faturamento, financeiro e Imposto de Renda" width="760">
</p>

## Links rápidos

- [Identidade](#identidade)
- [Identidade](#identidade)
- [O que valida](#o-que-valida)
- [Capturas](#capturas)
- [Decisões](#decisões)
- [FAQ](#faq)
- [Privacidade](docs/privacy.md)
- [Fontes oficiais](docs/SOURCES.md)

## Identidade

- **Direção visual:** v3 "Só o dia 20" — pedra `#F6F3EE`, tijolo `#8C3A12` como única cor de ação, Young Serif + Nunito Sans + IBM Plex Mono, bloco-pôster tijolo com 20 gigante e régua interativa dos 12 meses na landing (com modo escuro coerente em `data-theme="dark"`). Detalhes em [`docs/identidade.md`](docs/identidade.md).
- **Tipografia auto-hospedada:** Young Serif nos títulos, Nunito Sans na interface e IBM Plex Mono nas datas e números.
- **Estados acessíveis:** selos sem verde, sempre palavra + forma (pago em tinta sólida, atrasado em tijolo sólido, vencendo em contorno tijolo, em aberto em contorno cinza).
- **Design limpo:** sem grade de calendário mensal e sem blocos longos de texto inline; explicações vivem em popovers `ⓘ` (abre ao clicar, fecha fora ou com `Esc`; vira painel inferior no celular).
- **Regra da DASN:** exibida sempre como **31 de maio**, com popover pedindo confirmação no portal oficial ou com um contador quando cair em fim de semana.

## O que é

O Dia 20 é uma aplicação web em Laravel + Blade + Tailwind CSS 4 + Alpine.js para o Microempreendedor Individual (MEI) acompanhar prazos e rotinas do ano em 13 telas objetivas:

1. **Início (`/`)** — próximo dia 20 em destaque, o que vence agora (DAS, IRPF, DASN), medidor do teto, score de organização, como funciona e FAQ.
2. **DAS (`/ano/{year}`)** — lista dos 12 meses com deslocamento para dia útil, filtros (todos/pendentes/pagos), troca de ano, faixa da DASN e exportações `.ics`/CSV.
3. **Ficha do mês (`/ano/{year}/{month}`)** — destaque `20 → 22` quando cai em dia não útil, valores oficiais da guia 2026 (`R$ 82,05` comércio · `R$ 86,05` serviços · `R$ 87,05` misto), link para o PGMEI, registro de pagamento e lembretes.
4. **Faturamento (`/negocio/{business}/faturamento/{year}`)** — medidor do teto (R$ 81.000,00 ou proporcional) com alertas 80/100/120%, tabela editável mês a mês com soma ao vivo, registro detalhado, nota do teto 2027 (R$ 110.000,00), PDF mensal e CSV.
5. **Financeiro (`/negocio/{business}/financeiro/{year}`)** — entrou/saiu/saldo por mês, registro rápido de receitas (integrado ao faturamento) e despesas (`expenses`), com navegação entre meses.
6. **DASN (`/negocio/{business}/dasn/{year}`)** — prazo oficial 31 de maio com popover de confirmação, resumo automático do ano-calendário anterior, checklist, envio no portal oficial, PDF de resumo e lembretes.
7. **Notas fiscais (`/negocio/{business}/notas`)** — guia em 3 passos para o Emissor Nacional de NFS-e, organizador de XML de NFS-e já emitida (layouts Nacional e ABRASF, estado "revisar" para XML que não parseia, busca/filtro por situação, detalhe com tomador e ISS, totais da competência e vínculo com o faturamento; fixtures sintéticas em `fixtures/nfse/`, limites em [`LEGAL.md`](LEGAL.md)) e registro manual das notas do mês.
8. **Documentos (`/negocio/{business}/documentos`)** — atalhos para CCMEI e Cartão CNPJ nos portais oficiais + consulta ao vivo da situação do CNPJ. **Consulta CNPJ (`/negocio/{business}/consulta-cnpj`)** — consulta de qualquer CNPJ (cliente/fornecedor) com situação, CNAE principal e secundários, abertura, natureza, porte e MEI/Simples via BrasilAPI (dados públicos, cache de 24h, sem chave paga), histórico só da sessão e aviso honesto quando a fonte falha; limites em [`LEGAL.md`](LEGAL.md).
9. **Relatórios (`/negocio/{business}/relatorios`)** — geração em PDF (`SimplePdf`, `%PDF-1.4` nativo sem dependências externas) de relatório mensal, receita por categoria e resumo para a DASN, além de `.ics`/CSV.
10. **Simulador (`/simulador`)** — simulação de crédito pela Tabela Price (R$ 1.000 a R$ 30.000, 6x/12x/18x/24x, taxa de exemplo 1,89% a.m., aviso de que não é oferta).
11. **Imposto de Renda (`/negocio/{business}/imposto/{year}`)** — simulação interativa isenta × tributável (32% serviços, 8% comércio, 16% transporte de passageiros), limites de obrigatoriedade IRPF 2026 (R$ 35.584,00 tributáveis / R$ 200.000,00 isentos), os dois prazos de maio (IRPF até sexta, 29 de maio de 2026 às 23h59; DASN em 31 de maio), checklist e link para o programa da Receita Federal.
12. **Conta (`/conta`)** — dados do negócio editáveis, lembretes (3 dias antes, no dia, 7 dias opcional, DASN, eSocial dia 7 quando tem empregado), exportações (`.ics`, CSV, JSON), alteração de senha e exclusão em dois passos com senha.
13. **Acesso (`/entrar`, `/registro`, `/esqueci-senha`, `/redefinir-senha`)** — autenticação própria.

## O que não é

- Não calcula imposto oficial nem substitui o PGMEI ou a Receita Federal.
- Não paga o DAS nem transmite a DASN ou o IRPF.
- Não emite NFS-e/NF-e nem abre CNPJ, conta digital ou máquina de cartão.
- Não substitui um contador.

## Quickstart

**Atualização de uma instalação existente:** rode `php artisan migrate --force`. A migração `database/migrations/2026_12_30_000001_add_locale_to_users_table.php` adiciona `users.locale` e mantém as contas existentes em português. Defina `APP_LOCALE=en` e `APP_FALLBACK_LOCALE=en` para usar inglês como padrão para novos visitantes.

```bash
composer setup
php artisan serve
```

Abra `http://localhost:8000`. Credenciais de demonstração (seed local): `demo@dia20.example` / `senha-demo-1234`.

## O que valida

Validação no servidor é a autoridade; cada regra abaixo tem teste automatizado:

| Validação | Regra | Teste |
|---|---|---|
| CNPJ do MEI | Dígitos verificadores válidos; único por usuário; normalizado | [`tests/Unit/Rules/CnpjTest.php`](tests/Unit/Rules/CnpjTest.php), [`tests/Feature/BusinessTest.php`](tests/Feature/BusinessTest.php) |
| Competência e dia útil (DAS) | Dia 20 do mês seguinte à competência; deslocamento em fins de semana e feriados nacionais | [`tests/Unit/Domain/Obligations/CalendarTest.php`](tests/Unit/Domain/Obligations/CalendarTest.php), [`tests/Unit/Domain/Obligations/HolidaysTest.php`](tests/Unit/Domain/Obligations/HolidaysTest.php) |
| Faturamento e teto | Limite R$ 81.000 / proporcional, faixas 80/100/120%, soma mensal e CSV | [`tests/Unit/Domain/RevenueLimitTest.php`](tests/Unit/Domain/RevenueLimitTest.php), [`tests/Feature/RevenueTest.php`](tests/Feature/RevenueTest.php) |
| Financeiro (despesas e receitas) | Lançamento, saldo mensal, remoção e isolamento por dono | [`tests/Feature/FinancialTest.php`](tests/Feature/FinancialTest.php) |
| Consulta de CNPJ | Dígito verificador, CNAE principal/secundários, cache 24h, histórico da sessão sem gravar no banco, 404/503 honestos sem rede nos testes | [`tests/Feature/CnpjLookupTest.php`](tests/Feature/CnpjLookupTest.php) |
| Organizador de NFS-e | Parser Nacional/ABRASF testado com fixtures sintéticas (3 válidas, 1 inválida em "revisar"), dedupe por hash, tomador/ISS, busca/detalhe e vínculo sem duplicar o faturamento | [`tests/Unit/NfseXmlParserTest.php`](tests/Unit/NfseXmlParserTest.php), [`tests/Feature/NfseOrganizerTest.php`](tests/Feature/NfseOrganizerTest.php) |
| Telas v3 e PDFs | DASN (31 de maio), Notas, Documentos, Relatórios (`%PDF-1.4`), Simulador e IRPF | [`tests/Feature/V3ScreensTest.php`](tests/Feature/V3ScreensTest.php) |
| Lembretes e conta | Preferências (DAS, DASN, empregado/eSocial), envio `dia20:lembretes`, senha, export JSON e exclusão | [`tests/Feature/SendRemindersCommandTest.php`](tests/Feature/SendRemindersCommandTest.php), [`tests/Feature/PreferencesAndAccountTest.php`](tests/Feature/PreferencesAndAccountTest.php) |
| Exportações e segurança | `.ics`, CSV, headers CSP/segurança, auth e rate limit | [`tests/Feature/ExportTest.php`](tests/Feature/ExportTest.php), [`tests/Feature/SecurityHeadersTest.php`](tests/Feature/SecurityHeadersTest.php) |
| E2E, contraste e acessibilidade | 81 testes Playwright + Axe (light/dark, 360/390/768/1440px, reduced-motion, popovers) | [`e2e/`](e2e/) |

## Capturas

Geradas por `npm run screenshots` (Playwright + sharp + ffmpeg) com dados fictícios do `DemoSeeder`.

### Claro

| Superfície | Captura |
|---|---|
| Landing | ![Landing (claro)](docs/screenshots/landing-light.png) |
| DAS (Ano) | ![Ano (claro)](docs/screenshots/ano-light.png) |
| Ficha do mês (20 → 22) | ![Mês (claro)](docs/screenshots/mes-light.png) |
| Faturamento | ![Faturamento (claro)](docs/screenshots/faturamento-light.png) |
| Financeiro | ![Financeiro (claro)](docs/screenshots/financeiro-light.png) |
| DASN-SIMEI | ![DASN (claro)](docs/screenshots/dasn-light.png) |
| Imposto de Renda | ![Imposto de Renda (claro)](docs/screenshots/imposto-light.png) |
| Conta | ![Conta (claro)](docs/screenshots/conta-light.png) |

### Escuro e Mobile

| Superfície | Captura |
|---|---|
| Landing (escuro) | ![Landing (escuro)](docs/screenshots/landing-dark.png) |
| Ano (escuro) | ![Ano (escuro)](docs/screenshots/ano-dark.png) |
| Ano (mobile 390px) | ![Ano (mobile)](docs/screenshots/ano-mobile.png) |

Mais capturas (Notas, Documentos, Relatórios, Simulador, Login, Registro, Recuperação e modais) em [`docs/screenshots/`](docs/screenshots/).

## Como testar

```bash
composer check        # pint --test + phpstan (0 erros) + phpunit (156 testes, 473 asserções)
npm run build         # build Vite com fontes self-hosted
npx playwright test   # 81 testes E2E + Axe (light/dark, 360/390/768/1440px)
npm run screenshots   # regenera docs/screenshots e docs/assets/preview.gif
```

## Decisões

| Pasta | Responsabilidade |
|---|---|
| `app/Domain/Obligations` | Regras puras de calendário, feriados, status, valores 2026 e referências MEI |
| `app/Domain/Revenue` | Limite anual/proporcional do MEI, faixas 80/100/120% e tipos de receita |
| `app/Http/Controllers` | Orquestração HTTP para todas as 13 telas e exportações |
| `app/Http/Requests` | Validação de entrada no servidor |
| `app/Models` | Eloquent (`User`, `Business`, `Payment`, `Revenue`, `Expense`, `Reminder*`) |
| `app/Services` | Consulta CNPJ (`CnpjLookup`) e gerador nativo de PDF (`SimplePdf`) |
| `resources/views` | Blade + Alpine.js em pt-BR no tema v3 |
| `tests/` e `e2e/` | PHPUnit (156 testes) e Playwright + Axe (81 testes) |

Decisões detalhadas em [`docs/decisions.md`](docs/decisions.md) e identidade visual em [`docs/identidade.md`](docs/identidade.md).

## FAQ

**O Dia 20 paga o DAS ou envia a DASN/IRPF?**
Não. Ele organiza prazos e soma os seus registros locais. Emissão e envio acontecem nos portais oficiais (PGMEI, DASN-SIMEI, Emissor Nacional e Receita Federal).

**Qual o prazo da DASN-SIMEI?**
O prazo oficial é **31 de maio**. Quando cai no fim de semana, confirme sempre no portal oficial ou com um contador antes de contar com o próximo dia útil.

**Como os PDFs dos relatórios são gerados?**
Pelo serviço `App\Services\SimplePdf` em PHP puro (`%PDF-1.4` com codificação WinAnsi para acentos em português), sem dependências externas pesadas e validado por testes automatizados.

## Licença

MIT. Veja [LICENSE](LICENSE).

---

Feito por [Edson Cazarin](https://edsondev.com.br).
