# Privacidade

O Dia 20 armazena localmente (no banco configurado) os dados necessários para o serviço: conta do usuário (nome, e-mail, senha com hash), dados do MEI (CNPJ, nome do negócio, data de abertura, atividade), pagamentos registrados e receitas lançadas.

## Rede

- **Consulta de CNPJ (opcional)**: ao clicar em "Buscar CNPJ" no cadastro, o CNPJ informado é enviado à API configurada em `DIA20_CNPJ_API_URL` (por padrão BrasilAPI). A consulta é autenticada, limitada por taxa e cacheada. Não há envio automático.
- **Lembretes por e-mail**: quando configurado um mailer real, o app envia e-mails de lembrete para o endereço da conta.

## O que não fazemos

- Não vendemos nem compartilhamos dados.
- Não usamos rastreador de terceiros na aplicação.
- Não coletamos dados além do que o usuário informa.

Para excluir os dados, use "Excluir conta" na tela de conta (remove conta e dados associados) ou apague o banco no ambiente local.
