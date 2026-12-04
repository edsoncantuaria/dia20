# Dia 20 — sistema visual (saída do Stitch, projeto 15394551803174254548)

Papel arquivístico + tinta + carimbos de status. Calendário editorial, sem cara de fintech.

Cores: papel #F7F5F0 (fundo), cartão #FFFFFF / #FAF9F6, hairline #E4E2DD, tinta #18181B (primária, texto, botão),
terracota #C2410C (atrasado/urgente), verde #15803D (pago), âmbar #B45309 (vence em 7 dias), ardósia #64748B (metadados, dias inativos).
Tipografia: Newsreader 500 (títulos, nome do mês; 36/44, 28/36 mobile, 24/32), Inter (UI; 16/24, 14/20, 13/18),
JetBrains Mono 500 tabular-nums (datas, valores R$, CNPJ, carimbos; 13, 12, 11 com tracking .02-.06em).
Formas: raio 4px (botão, input, carimbo), 8px (cartão, modal). Sem sombras pesadas; elevação por hairline 1px; popover/modal: 0 4px 16px rgba(24,24,27,.06).
Carimbos de status: mono caixa-alta 11px, borda 1px, fundo tingido 5–8%: PAGO verde, ATRASADO terracota, VENCE EM 7 DIAS âmbar, EM ABERTO ardósia.
Layout desktop: sidebar fixa 240px + grade de 12 colunas; tablet: trilho de ícones; mobile: coluna única com o cartão "Dia 20" no topo e agenda rolável.
Grade do calendário: hairline contínua; o dia 20 de cada mês com tinta/papel destacados.
Foco: borda de tinta 1px + anel visível (não remover outline sem substituto). Contraste AA mínimo.
Dark mode: papel vira #1B1C19, tinta vira #F2F1EC, hairline #3A3B37; mesmos carimbos com cores ajustadas para AA.
