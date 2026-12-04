# Changelog

## 0.2.0 - 2026-12-04

### Interface (Fase B)

- Layout de app com sidebar (desktop), trilho de ícones (tablet) e navegação móvel com cartão no topo.
- Tema claro/escuro com persistência local e respeito a `prefers-color-scheme` (sem flash).
- Tela de ano com grade de 12 meses, dia 20 destacado, carimbos de status e painel "O que vence agora".
- Tela de mês com lista tipo livro-caixa, observações e histórico de pagamento.
- Modal acessível reutilizável para confirmações (marcar como pago, desfazer, apagar conta).
- Landing pública com calendário anual demonstrativo (dados fictícios gerados pelo domínio).
- Telas próprias de login, registro, recuperação/redefinição de senha e onboarding do MEI.
- Tela de conta com alteração de senha, exportação de dados e exclusão com confirmação.
- Páginas de erro 403/404/419/429/500/503 em PT-BR.
- PWA: manifest, service worker, página offline, ícones, favicon, apple-touch-icon e imagem OG.
- CSS de impressão para folha de prazos do ano (A4).
- Fontes self-hosted (Newsreader, Inter, JetBrains Mono).
- Testes de navegador com Playwright + axe.

## 0.1.0 - 2026-12-04

- Fase A: domínio de obrigações (DAS/DASN), autenticação própria, cadastro de MEI, painel ano/mês, marcação de pagamento, preferências de lembrete, exportações ICS/CSV/JSON, comando de lembretes, testes e qualidade.
