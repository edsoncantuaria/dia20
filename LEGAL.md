# Notas legais e limites

O Dia 20 é uma ferramenta de organização para o MEI. Não substitui contador,
PGMEI, Receita Federal nem os portais oficiais de emissão.

## Organizador de NFS-e

- **Não é emissor.** A NFS-e oficial é emitida no Emissor Nacional
  (portal do governo) ou no sistema da prefeitura. O Dia 20 não se conecta
  à prefeitura, ao portal nacional nem usa certificado digital (A1) ou
  conta gov.br.
- O organizador apenas lê o **XML de uma nota já emitida**, enviado pelo
  próprio usuário, e guarda os campos extraídos na conta dele.
- Layouts lidos: **NFS-e Nacional** (`infNFSe` + DPS) e **ABRASF municipal**
  (`CompNfse/Nfse/InfNfse`). Outros layouts municipais não são prometidos:
  o XML fica em estado "revisar" para completar manualmente.
- Campos extraídos (schema): número, código de verificação/chave,
  competência, data de emissão, prestador (documento e nome), tomador
  (CNPJ/CPF e nome), código e descrição do serviço, valor do serviço, ISS,
  valor líquido e município. Campo ausente no XML aparece como "—", nunca
  é inventado.
- Nota organizada entra no faturamento do mês da competência. Conferir
  valor, tomador e competência continua sendo responsabilidade do usuário;
  em caso de divergência, vale o documento oficial do portal emissor.
- NF-e de mercadoria (SEFAZ estadual) está fora do organizador.
- As fixtures em `fixtures/nfse/` são **sintéticas**, com CNPJ/CPF
  fictícios. Nenhuma nota real faz parte do repositório.
