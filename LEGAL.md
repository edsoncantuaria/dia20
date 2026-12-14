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

## Consulta de CNPJ

- Fonte: **BrasilAPI** (`brasilapi.com.br/api/cnpj/v1`), serviço público e
  gratuito com dados cadastrais públicos da Receita Federal. Sem chave paga,
  sem scraping e sem venda de dado cadastral.
- Campos exibidos, só os que a fonte devolve: razão social, nome fantasia,
  situação cadastral, CNAE principal e secundários, data de abertura,
  natureza jurídica, porte, opção pelo MEI/Simples Nacional e endereço
  resumido (logradouro, município, UF).
- **Fora do escopo:** CPF, score de crédito, protestos, Serasa, quadro
  societário e qualquer dado de pessoa física.
- Cache de 24 horas por CNPJ e limite de consultas por minuto na rota.
  O histórico da tela de consulta fica **só na sessão**; nada é gravado no
  banco.
- Se a fonte estiver indisponível ou o CNPJ não existir, a tela avisa e
  nenhum dado é inventado ou estimado. Em caso de divergência, vale o
  cartão CNPJ oficial da Receita Federal.
- A decisão de usar a BrasilAPI ao vivo (em vez de fixtures) já existia no
  onboarding; a consulta arbitrária reaproveita o mesmo adaptador, com
  testes sem rede (respostas simuladas).
