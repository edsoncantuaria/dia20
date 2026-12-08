# Identidade visual — Dia 20 v3 (“Só o dia 20”)

O Dia 20 é uma **ficha de vencimento**: fundo pedra claro, tinta escura, vinho como única cor de ação, números diretos e uma coisa principal por tela. Sem grade de calendário mensal (o dia que importa é o 20, e só ele).

## Paleta

### Tema claro

| Token | Hex | Uso |
|---|---|---|
| `--bg` | `#F5F4F0` | Fundo pedra claro |
| `--surface` | `#FFFFFF` | Cartões e superfícies |
| `--surface-soft` | `#EFEDE7` | Cabeçalhos de tabela e chips neutros |
| `--ink` | `#1A1817` | Tinta principal e selo de pago |
| `--ink-soft` | `#3F3B37` | Textos de apoio |
| `--muted` | `#635E56` | Rótulos e metadados (contraste WCAG AA) |
| `--line` | `#E2DED5` | Divisórias sutis |
| `--line-strong` | `#C8C3B6` | Contornos de botões secundários e campos |
| `--accent` / `--accent-btn` | `#7E2231` | Vinho — única cor de ação |
| `--accent-deep` | `#5C1822` | Vinho profundo (hover e destaques) |
| `--accent-soft` | `#F7E9EB` | Fundo suave de faixas e alertas |
| `--accent-line` | `#E3C3C8` | Borda suave de faixas e perigo |

### Tema escuro (`:root[data-theme="dark"]`)

| Token | Hex | Uso |
|---|---|---|
| `--bg` | `#171514` | Pedra escura |
| `--surface` | `#211E1D` | Superfícies elevadas |
| `--surface-soft` | `#2A2624` | Fundos secundários |
| `--ink` | `#F5F4F0` | Tinta clara principal |
| `--muted` | `#ADA79D` | Rótulos (contraste WCAG AA) |
| `--accent` | `#E58291` | Links, contornos e destaques |
| `--accent-btn` | `#9B2C3E` | Botões de ação com texto branco |
| `--accent-soft` | `#311B1F` | Fundo suave de faixas |

## Tipografia (auto-hospedada via `@fontsource`)

- **Display e números gigantes:** Space Grotesk (`500`, `700`)
- **Interface:** Inter (`400`, `500`, `600`)
- **Rótulos, datas e valores:** IBM Plex Mono (`400`, `500`, `600`, `tabular-nums`)

## Selos de situação (palavra + forma, nunca só cor)

- **Pago:** selo sólido na cor de tinta (`--ink`, nunca verde)
- **Atrasado:** selo vinho sólido (`--accent-btn`)
- **Vencendo:** contorno vinho (`--accent`)
- **Em aberto:** contorno cinza (`--line-strong`)

## Regra de limpeza e explicações

- Sem texto longo inline: toda explicação secundária fica em **popover ⓘ** (abre ao clicar, fecha clicando fora ou com `Esc`; em telas estreitas vira painel inferior fixo) ou em acordeão `<details>`.
- Sem grade de calendário mensal: a página do ano mostra a lista dos 12 meses e a ficha do mês destaca o dia 20 e o deslocamento para o próximo dia útil quando aplicável.
- **Regra da DASN:** o prazo oficial é sempre exibido como **31 de maio**, acompanhado de popover de confirmação pedindo para validar no portal oficial ou com um contador quando cair em fim de semana.

## Movimento e acessibilidade

- Transições de interface ≤ 200 ms; entrada de página `.animar` em 450 ms (apenas opacidade).
- `prefers-reduced-motion: reduce` desliga animações e transições.
- `:focus-visible` com contorno de `2px solid var(--accent)` e `outline-offset: 2px`.
- Links dentro de parágrafos mantêm sublinhado para não depender apenas de cor.
