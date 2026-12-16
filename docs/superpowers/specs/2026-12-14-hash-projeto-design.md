# Hash do projeto — desenho

Aprovado em 14/12/2026.

## Por quê

O hash do código é exigido no registro de software do INPI, que ficou fora da primeira versão (branch
`feat/registro`). Por enquanto o hash serve só para **consulta interna** e para um **balanço manual**: ver quais
projetos concluídos já geraram hash e quais não.

## O que é

- Um campo de texto livre **"Hash"** no projeto (coluna `hash` em `projetos`, nula). Sem validação de formato: pode
  ser o hash do projeto zipado ou outro que a equipe gerar. Espaços nas pontas são cortados; vazio vira nulo.
- **Quando aparece:** na janela do projeto, só com o status **Concluído**. Reaberto, o hash continua guardado e só
  fica escondido; volta a aparecer quando concluir de novo.
- **Quem vê e edita:** quem tem `editar_projetos`. Alunos e clientes não veem (nem na janela nem na exportação).
- **Balanço:** coluna **Hash** na exportação (CSV e Excel; o PDF fica sem ela, como já fica sem Matrículas, porque o hash não cabe na página), só para quem tem `editar_projetos`, como a coluna
  Matrículas. Vazia quando o projeto não tem hash.

## Fora agora

- Hash por partes (API, Mobile, Web): o usuário escolheu um campo só; partes, se precisar, depois.
- Selo "sem hash" no quadro, filtro por hash, contagem no painel de dados.
- Ligação com `registros_software.hash` (da `feat/registro`): quando o registro voltar, ele pode ler o hash do
  projeto.
- Importação: a coluna Hash não entra no modelo de importação e é ignorada se vier na planilha.

## Abordagens consideradas

- **Coluna no projeto (escolhida):** a mais simples; a exportação lê direto.
- Lista de hashes por parte (tabela à parte): descartada com a decisão de um campo só.
- Reaproveitar `registros_software.hash`: descartada; pertence à `feat/registro` e criaria conflito no merge.

## Decisões minhas (a conferir)

- Limite de tamanho: 500 caracteres (cabe SHA-512 em hex com folga).
- O campo fica numa seção própria "Hash" da janela, editável no lugar (salvar/cancelar), no mesmo padrão das
  outras seções; sem recado automático ao salvar.
