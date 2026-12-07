# Importação completa os projetos que já existem

Data: 07/12/2026 · Tamanho: mudança média (design curto)

## Por quê
O fluxo do semestre usa duas planilhas:
1. A **da professora de TCC** (modelo ALUNO, MATRÍCULA, TIPO, TÍTULO, ORIENTADOR, OBSERVAÇÃO). Ela cria os projetos, com o nome curto do app ("Fotomac").
2. A **da CITEC** ("Projetos TCC 2026", aba do semestre). Ela tem mais informação: Nome do Projeto (o nome longo), Nome App, Curso, Categoria, Professora Responsável e Devs.

Importar a planilha da CITEC depois da da professora deveria **completar** os projetos que já existem. Hoje isso não acontece, por dois motivos:
- Um projeto que já existe só ganha alunos e matrículas. Os outros campos não mudam, nem quando estão vazios.
- O projeto é reconhecido só pelo nome. Na planilha da CITEC, o nome que bate com o da professora está na coluna **Nome App**, não em Nome do Projeto. Por isso ela criaria projetos duplicados.

## Objetivos
- **Completar sem sobrescrever.** Num projeto que já existe no semestre, cada um destes campos que estiver **vazio no sistema** recebe o valor da planilha: Professor(a) cliente, Aluno solicitante, Curso/setor, Orientador e Finalidade (com o texto de "Outro"). Campo preenchido no sistema **nunca** muda. Devs e matrículas continuam como hoje: só se acrescenta o que falta.
- **Coluna Nome App.** Cabeçalhos aceitos: "Nome App", "Nome do app", "App" e "Aplicativo". Uma linha da planilha casa com um projeto do semestre quando o nome normalizado do projeto é igual ao **Projeto** da linha **ou** ao **Nome App** da linha.
  - Se uma linha casar com um projeto pelo Projeto e com outro pelo Nome App, vale o Projeto.
  - Uma linha sem Projeto mas com Nome App é válida: o Nome App vira o nome. A planilha da CITEC tem linhas assim ("Interpretarte", "Sênior teste funcional").
  - Num projeto **novo**, o nome é o Projeto da linha, ou o Nome App quando o Projeto está vazio. O Nome App não é guardado em outro lugar.
- **Prévia.** O grupo "ganham alunos" passa a ser **"Vão ser completados"**. Para cada projeto, a prévia mostra o que entra: os alunos e as matrículas novos e os campos preenchidos, cada campo com o valor novo (ex.: "Curso: Marketing"). Os contadores e os textos acompanham ("N completados" no lugar de "ganham alunos").
- **Gravação.** Confere de novo, como já se faz com os devs: um campo que alguém preencheu entre a prévia e a confirmação não é sobrescrito.

## Fora do escopo
- Sobrescrever valores que já existem, ou dar a opção de sobrescrever.
- Trocar o nome do projeto que já existe, por exemplo pelo nome longo.
- Mudar etapas ou status de projetos que já existem. Hoje as etapas e o status da planilha só valem para projetos novos, e isso continua assim.
- Criar a observação/recado em projeto que já existe. Isso também continua como hoje: só projeto novo ganha recado.

## O que não pode acontecer
- Um campo que já está preenchido mudar.
- Uma linha da planilha completar dois projetos ao mesmo tempo.
- Duas linhas que casam com o mesmo projeto (pelo nome e pelo app) virarem projetos separados. Elas se juntam, como já acontece com títulos repetidos.

## Testes
- Completa só os campos vazios. Os preenchidos ficam iguais, com teste que compara antes e depois.
- Casa pelo Nome App. Cria projeto novo quando nem o Projeto nem o Nome App casam.
- Linha sem Projeto e com Nome App: cria o projeto com esse nome, ou completa o que já existe.
- Prévia: lista os campos que vão ser completados. Um projeto sem nada a completar aparece em "já existe".
- Campo preenchido entre a prévia e a confirmação não é sobrescrito.
- Ponta a ponta com o formato real: importar uma planilha no modelo da professora e depois uma no formato da aba 2026.2 da CITEC (Nome do Projeto, Nome App, Curso, Categoria, Professora Responsável, Contato, Devs, Documentação). O resultado é cada projeto completado, sem duplicar nenhum.
