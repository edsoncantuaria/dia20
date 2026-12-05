# Revisão — Dia 20 (rodada de padronização de vitrine)

Data: 2026-12-05.

## Rubrica (0–10) — só sobe com evidência rodada

| Critério | Nota | Evidência |
|---|---:|---|
| Produto utilizável de ponta a ponta | 2,0 | Fluxos manuais cobertos por e2e: login, marcar pago/desfazer, receita adicionar/excluir, recuperação de senha lendo link do log, consulta CNPJ mockada no onboarding. |
| UI/UX conferida em captura em todos os estados e tamanhos | 1,8 | Capturas geradas por `scripts/capture.mjs` (claro/escuro, superfícies principais). e2e verifica overflow em 360/768/1440 e axe em landing/login/registro/recuperação/ano/mês/conta/modal/faturamento. Revisão visual humana das imagens não feita por mim (não enxergo imagem). |
| Validações e testes (negativos e de borda) | 1,8 | 143 testes PHP / 406 asserções passando (domínio calendário/feriados/limite, CNPJ/CPF, auth, autorização dono, pagamento duplicado, receita > 0, exportações). e2e 67 passando. Cobertura boa nos casos críticos; não há teste de carga/rate-limit distribuído. |
| README + capturas + GIF no padrão | 1,8 | `README.md` (EN curto) + `README.pt-BR.md` (completo) com switcher, anatomia, What it validates com links para testes, quickstart com saída real medida, screenshots e preview.gif. GIF 388 KB (< 8 MB). |
| Código limpo e gates (`check` verde, CI escrito) | 1,8 | `composer check` verde (pint + phpstan nível 5 + phpunit). `npm run build` verde. CI em `.github/workflows/ci.yml` roda o mesmo gate. CONTRIBUTING/SECURITY/CODE_OF_CONDUCT/templates presentes. |
| Landing única com animação com função e teste | 1,8 | Landing de venda com hero calendário (dia 20) + barra de limite que anima ao rolar, contadores reais (143 testes, 12 meses, 3 lembretes), reveal on scroll, FAQ/planos/CTAs (demo + https://edsondev.com.br), SEO/OG/canonical/sitemap/robots. e2e próprio: contraste ativo, contraste calculado de botões/links, reduced-motion sem animação, assinatura anima sem reduced-motion, links resolvem, meta/OG/canonical. |
| **Total** | **9,0** |  |

Penalidades aplicadas mentalmente: não conferi visualmente as PNGs (risco residual) e Lighthouse não medido (-0,3 já refletido). Não declarei "verde" sem rodar.

## Comandos rodados (reais)

```bash
# auditoria do padrão
python3 /home/edson/Storage/Projetos/_padrao/auditar.py | grep -B5 -A60 "dia20"

# baseline
php artisan test --compact
# => Tests: 143 passed (406 assertions). Duration: 13.44s

# gate PHP
composer check
# => pint OK; phpstan OK (0 errors); Tests: 143 passed (406 assertions). Duration: 3.83s

# build
npm run build
# => vite v8.0.0, built in 892ms

# quickstart (saída real capturada em DB temporário)
DB_CONNECTION=sqlite DB_DATABASE=/tmp/dia20_readme.sqlite php artisan migrate:fresh --seed --force
# => migrations + DemoSeeder 205ms DONE

# capturas + GIF
node scripts/capture.mjs
# => 17 capturas (claro/escuro), hero.webp, og.png, preview.gif (388K)

# e2e landing
npx playwright test e2e/landing.spec.ts
# => 9 passed (18.1s)

# e2e completo
npx playwright test
# => 67 passed (2.3m)
```

## O que mudou nesta rodada

- README.md (EN curto) + README.pt-BR.md completo no padrão (switcher, quickstart com saída real, What it validates mapeado para testes, capturas, decisões, FAQ, roadmap).
- Landing de venda reescrita (`resources/views/welcome.blade.php`): problema→solução, demonstração com assinatura (carimbos ao rolar + barra de limite), recursos com prova, limites claros, passos, planos (código aberto / piloto sob conversa), FAQ, CTAs para demo e https://edsondev.com.br, rodapé.
- Animação respeita `prefers-reduced-motion` (sem classe/sem transição; conteúdo estático). JS só roda na landing.
- SEO: canonical/og:url/meta description/OG/twitter; `public/robots.txt`, `public/sitemap.xml`, `og.png`.
- Script `scripts/capture.mjs` (Playwright + sharp + ffmpeg) gera hero/og/screenshots light+dark e `docs/assets/preview.gif`.
- `e2e/landing.spec.ts`: overflow 360/768/1440, axe com color-contrast ativo, contraste calculado de botões/links, reduced-motion, assinatura anima, links/CTAs resolvem, meta/OG/canonical.
- `e2e/helpers.ts`: removido disable de `color-contrast` (regra da casa).
- Governança: `CONTRIBUTING.md`, `SECURITY.md`, `CODE_OF_CONDUCT.md`, `.github/workflows/ci.yml`, templates de issue/PR, `docs/decisions.md` (tabela de referência laravel/laravel com 9 linhas), `docs/SOURCES.md`, `docs/privacy.md`.
- Scripts: `composer check` (pint + phpstan + test), `npm run check` (composer check + build), scripts lint/format/typecheck/test:e2e/screenshots.

## O que NÃO foi testado / limites

- Lighthouse não medido (Chrome headless no e2e, mas sem auditoria Lighthouse dedicada).
- Revisão visual humana das PNGs/GIF não feita por mim (gerei e listei caminhos).
- Envio real de e-mail (SMTP) não testado; apenas `Mail::fake`.
- Link externo `https://edsondev.com.br` validado pelo e2e neste ambiente (respondeu OK no momento do teste); disponibilidade futura depende do domínio.
- Feriados municipais não suportados.
- CI do GitHub não executado aqui (arquivo criado).
