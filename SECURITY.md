# Política de segurança

## Versões suportadas

O Dia 20 é mantido no branch `main`. Correções de segurança são avaliadas contra o estado atual do `main`.

## Como reportar uma vulnerabilidade

Não abra issue pública para vulnerabilidade suspeita.

Envie um e-mail para **security@edsondev.com.br** com:

- descrição do problema e impacto esperado;
- passos para reproduzir (prova de conceito mínima);
- versão/commit testado e ambiente;
- qualquer mitigação que você tenha identificado.

Se possível, remova dados pessoais, tokens e segredos dos logs antes de enviar.

## O que esperar

- confirmação de recebimento quando o reporte for lido;
- avaliação do impacto e definição de correção;
- divulgação coordenada após correção disponível.

## Escopo e limites

Em escopo: código da aplicação, autenticação, autorização, exposição de dados, CSRF, injeção, vazamento de informação e configuração insegura do projeto.

Fora de escopo por si só: comportamento de serviços externos (PGMEI, Receita Federal, BrasilAPI), conta comprometida por senha fraca do próprio usuário, ou uso fora do modelo de ameaça descrito no README. Ainda assim, reporte se a integração tornar o impacto maior.

O Dia 20 lida com dados de negócio do MEI (CNPJ, nome, receita). Trate qualquer exposição indevida desses dados como issue de segurança.
