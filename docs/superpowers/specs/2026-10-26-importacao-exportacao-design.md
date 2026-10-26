# Importação e exportação de planilhas, semestre vigente pela data — design

Data: 26/10/2026 · Branch: `feat/importacao-exportacao` (sai de `develop`).

## Intenção

O CITEC usa duas planilhas para acompanhar os projetos de TCC, e o sistema precisa conversar com as duas. A importação do quadro já existe desde 06/10/2026 (`app/Planilhas`) e aceita o primeiro modelo. Agora ela precisa aceitar também o segundo. A exportação também já existe, mas só no quadro. Ela precisa ficar mais enxuta (só os dados que os dois modelos têm em comum), ganhar um PDF institucional com as logos do CESMAC e do CITEC, chegar à área de registro de software e deixar claro o que vai sair antes de baixar.

Exportar o que está filtrado na tela foi aprovado pelo usuário como recurso. Ele serve de **levantamento**: filtrar por finalidade ou status e exportar mostra, por exemplo, quais tipos de projeto mais saem num semestre. Por isso o recurso fica, é documentado e aparece claramente para quem exporta.

O "semestre vigente" passa a vir da data da máquina. Hoje ele é o quadro mais recente, e um 2027.1 criado de teste virou o principal sem querer. Esse quadro de teste já foi apagado do banco de desenvolvimento.

## Os dois modelos de planilha do setor

1. **`~/Downloads/Projetos TCC 2026 - 2026.1.csv`** (recebido em 30/09). Colunas: Nome do Projeto, Curso, Categoria, Professora Responsável, Contato, Devs, "Resumo ?". A importação atual já aceita esse modelo, e ele não muda.
2. **`docs/TCC 2026-2.xlsx`** (recebido em 26/10). Abas: **TCC** (ALUNO, TIPO, TÍTULO, ORIENTADOR), **Pré-Banca** e **Banca Final**.

O segundo arquivo tem nomes reais de alunos, então **não deve ser versionado**. Ele fica fora do commit: inclua `docs/TCC 2026-2.xlsx` no `.gitignore`. Os testes usam uma planilha com o mesmo layout e dados fictícios, montada no próprio teste.

## Objetivos

### 1. Importar o modelo "TCC 2026-2"

Decisões do usuário:
- Lê **só a primeira aba** (TCC). As abas de banca ficam de fora.
- Só entram linhas com **TIPO = "Projeto"**. Linhas com **TIPO = "Artigo" nem são lidas**: não contam como erro, não aparecem na prévia e não são gravadas. Isso pode mudar no futuro.
- **ALUNO** vai para **Dev(s)** (`devs_texto`). Na planilha, o aluno é o estudante de computação que desenvolve o projeto como TCC.
- **Aluno solicitante** (`aluno_solicitante`) e **Dev(s)** são pessoas diferentes. O aluno solicitante é uma espécie de assistente do professor que pediu o sistema; o dev é quem desenvolve. Por isso o cabeçalho "Aluno" muda de destino conforme a planilha: numa planilha **com coluna TIPO** (modelo TCC), ele vai para Dev(s); numa planilha **sem** TIPO, continua indo para Aluno solicitante, como hoje. (A regra é escolha minha.)
- **TÍTULO** vira o nome do projeto (`nome`; "titulo" já é sinônimo aceito) e **ORIENTADOR** vira `orientador`.

Escolhas minhas, que o usuário viu e não contestou:
- **Títulos repetidos** na mesma planilha (3 casos no arquivo real; são projetos em dupla ou trio, um aluno por linha) viram **um projeto só**, com os alunos juntos em Dev(s), separados por vírgula, na ordem em que aparecem. A comparação de títulos usa `ColunasProjeto::normalizar` (sem acento, sem diferença de maiúsculas, espaços simples). Vale para qualquer planilha importada, não só para esse modelo.
  - Ao juntar as linhas, cada campo fica com o **primeiro valor preenchido** na ordem da planilha. Valores diferentes depois desse são descartados sem virar erro. Uma linha do grupo com erro, como TIPO inválido, é recusada sozinha na prévia, com o número dela, e as outras linhas do mesmo projeto seguem. A prévia mostra o projeto juntado com os números de todas as suas linhas.
  - **Título que já existe no semestre (decisão do usuário):** os alunos da planilha que ainda não estão em Dev(s) **são acrescentados** ao fim de Dev(s) do projeto existente, separados por vírgula. Para saber se o aluno já está lá, os nomes são comparados com `ColunasProjeto::normalizar`. **Nenhum outro campo** do projeto existente muda, para não desfazer o que foi corrigido à mão no sistema.
  - A prévia separa esses projetos num grupo "**atualizados**", com os nomes que vão entrar (ex.: "ConectaSUS TDAH: + Thiago"). Um projeto existente sem aluno novo continua aparecendo como "já existente", sem alteração.
  - A regra vale para qualquer planilha com Dev(s) preenchido, não só para o modelo TCC.
- Projetos vindos de uma planilha que tem a coluna TIPO entram com **finalidade TCC**. Se a planilha tiver uma coluna Finalidade, vale a coluna.
- Se TIPO estiver vazio, a linha conta como Projeto, porque o arquivo real tem uma linha com TIPO vazio. Outro valor que não seja "Projeto" nem "Artigo" vira erro na prévia daquela linha.
- O resto do fluxo atual continua: o semestre de destino é o do quadro aberto, há prévia antes de gravar (novos, já existentes, erros por linha) e um projeto com o mesmo nome no semestre conta como "já existente".

### 2. Semestre vigente pela data da máquina

- `Quadro::vigente()` passa a ser o quadro do semestre de `Quadro::semestrePara(Carbon::today())`: janeiro a junho é AAAA.1, julho a dezembro é AAAA.2. Em 26/10/2026, isso dá 2026.2.
- Se o quadro desse semestre não existir, ele é **criado ao abrir** (estendendo o `vigenteOuCriar()` que já existe). Todo lugar que hoje pede o vigente passa a usar essa regra: página inicial, registro, destino padrão, `ehVigente()`.
- **Semestres futuros continuam podendo ser criados antes da hora** (decisão do usuário). Eles aparecem no menu lateral, mas só viram o principal quando a data chegar. `proximoSemestreSugerido()` sugere o semestre seguinte ao **mais recente que já existe**. Assim o botão "novo semestre" continua avançando um de cada vez, mesmo que já exista um semestre futuro.
- Nos testes, a data é fixada com `Carbon::setTestNow()` / `$this->travelTo()`.

### 3. Exportação: colunas dos dois modelos, nos dois lugares

- **Colunas (decisão do usuário: só o que aparece nos dois modelos, sem Contato):**
  - Quadro: Semestre · Projeto · Dev(s) · Professor(a) · Aluno solicitante · Curso · Orientador · Status
  - Registro: Semestre · Projeto · Dev(s) · Professor(a) · Aluno solicitante · Curso · Orientador · Etapa do registro
  - Dev(s) e Aluno solicitante ficam em **colunas separadas**. O aluno solicitante já aparece no modelo 1, junto da professora, em "Professora (aluno X)", então ele entra na exportação. (Escolha minha. Sem ele, a reimportação perderia o dado.)
  - No PDF, a coluna Semestre fica de fora, porque o semestre já está no título.
- CSV e Excel deixam de levar Finalidade, Observação, as 5 etapas e "Transferido de". Os dados continuam no sistema.
- O arquivo exportado precisa **poder ser reimportado** sem ajuste: os nomes das colunas têm que ser reconhecidos por `ColunasProjeto::campoDoTitulo` (incluir os sinônimos novos: "dev(s)", "professor(a)", "aluno solicitante", "etapa do registro" etc.).
- A garantia de "reimportável" vale para a **exportação do quadro**. A exportação do registro é para leitura e levantamento, não para reimportar, porque a importação no registro está fora do escopo. Se alguém importar esse arquivo no quadro, a coluna "Etapa do registro" é reconhecida e ignorada, sem aviso de coluna desconhecida, e os projetos entram como no fluxo normal. (Escolha minha.)
- O modelo de importação para baixar (`importacao.modelo`) passa a usar as mesmas colunas, sem Semestre.
- **Área de registro:** novos botões de exportar (CSV, Excel, PDF), com o mesmo comportamento do quadro: os projetos `emRegistro()` do semestre, com a busca (`q`) e o filtro de etapa (`etapa`) da tela. Ordenação por nome, como a tela.
- Nomes de arquivo: `projetos-2026.2.{csv,xlsx,pdf}` e `registro-2026.2.{csv,xlsx,pdf}`.

### 4. Exportar o que está na tela, avisando antes

- A exportação continua seguindo a busca e os filtros da tela (quadro: busca, status, finalidade e ordem; registro: busca e etapa).
- **Antes de escolher o formato** aparece um aviso curto dizendo o que vai sair (a forma exata do aviso é escolha minha):
  - com filtro: "Vai exportar **4 de 19 projetos** do semestre 2026.2, filtrados por Status: Concluído · Busca: “IA”", mais um link **"Exportar o semestre inteiro"**, que leva aos mesmos formatos sem os filtros;
  - sem filtro: "Vai exportar **os 19 projetos** do semestre 2026.2".
  - depois vêm os botões CSV · Excel · PDF.
- O mesmo resumo vai no subtítulo do PDF e numa **linha de resumo no topo do CSV/Excel**, acima do cabeçalho (ex.: "Projetos do semestre 2026.2. 4 de 19 projetos. Status: Concluído"). Isso é escolha minha: o arquivo circula sem contexto.
- A importação **pula linhas antes do cabeçalho**. Ela procura, entre as primeiras 5 linhas, a primeira que tenha uma coluna reconhecida como `nome` e trata essa linha como cabeçalho. Assim, um arquivo exportado pode ser reimportado direto.

### 5. PDF no modelo B ("documento institucional", escolhido pelo usuário)

Mockup aprovado: `.superpowers/brainstorm/46965-1793013221/content/pdf-layout.html`, opção B.
- A4 deitado, fundo branco.
- Cabeçalho: **logo do CESMAC à esquerda**, **logo do CITEC à direita**, título no centro ("Projetos do semestre 2026.2" / "Registro de software · 2026.2", em azul `#1C3569`), subtítulo cinza com "CITEC · Centro de Inovação e Tecnologia · N projetos" e o resumo do filtro, e uma linha azul `#4A6296` de 3 px embaixo.
- Tabela com cabeçalho azul `#4A6296` e texto branco, linhas alternadas em `#F5F7FC`, nome do projeto em negrito, Status com a pílula colorida que o PDF atual já usa. No registro, a Etapa do registro aparece como texto simples.
- O cabeçalho da tabela se repete em cada página (`thead` com `display: table-header-group`).
- Rodapé em todas as páginas: "Gerado em dd/mm/aaaa às hh:mm" à esquerda e "Página X de Y" à direita (via `page_script`/canvas do dompdf).
- **Logos:**
  - CESMAC: `~/Downloads/Rectangle 49.png` (104×30 px), copiada para `public/logo-cesmac.png`. É pequena e pode sair um pouco borrada. O usuário foi avisado e pode mandar uma versão maior depois; basta trocar o arquivo.
  - CITEC: o selo `public/logo-cesmac-citec.svg`, rasterizado em PNG de alta resolução (o dompdf lida mal com SVG complexo), salvo em `public/logo-citec-pdf.png`.
  - As duas logos entram embutidas em base64, como o PDF atual já faz.

### 6. Documentação

Em `docs/requisitos.md` (seção de importar/exportar) e no `README.md`, explicar:
- que a importação aceita os dois modelos e o que acontece com Artigo, abas de banca e títulos repetidos;
- que **a exportação segue a busca e os filtros da tela**, com o exemplo de levantamento ("filtre por finalidade e exporte para ver quais tipos de projeto mais saem no semestre") e o aviso antes de exportar;
- que o vigente vem da data da máquina.

Atualizar também `docs/prd.md` onde ele ainda diz que a importação "aguarda a planilha modelo".

## Fora do escopo

- **Importar no registro de software.** Ainda não se sabe se o setor tem um modelo próprio. Só a exportação do registro entra agora.
- Importar ou exportar dados de **banca** (Pré-Banca/Banca Final) e de **Artigo**.
- **Contato** em qualquer exportação.
- Importar PDF (PDF é só exportação).
- Configuração de colunas pelo usuário, escolha de modelo de PDF ou outros formatos.

## O que seria um fracasso mesmo funcionando

- O arquivo exportado não ser reimportado como está.
- Alguém exportar uma lista filtrada achando que era o semestre inteiro, sem ver o aviso.
- A planilha real do setor (`docs/TCC 2026-2.xlsx`) ou nomes de alunos irem parar no git.
- Importar artigos ou duplicar projetos em dupla.

## Restrições

- Stack e convenções: `backend-citec` e `frontend-citec` (TDD com PHPUnit, paleta travada, mobile-first, `make test`).
- Bibliotecas já instaladas: OpenSpout 5 (Excel) e barryvdh/laravel-dompdf (PDF). Nenhuma dependência nova é necessária. Para rasterizar o SVG uma única vez, pode usar uma venv com cairosvg ou outra ferramenta local; a máquina não tem ImageMagick (ver CLAUDE.md).
- A proteção contra fórmulas (`ColunasProjeto::semFormula`) e o CSV com BOM e `;` continuam.

## O que fica com quem constrói

Nomes de classes e métodos; se Quadro e Registro dividem um exportador com colunas parametrizadas ou têm classes próprias; o markup exato do aviso de exportação (painel, popover ou janela), desde que fique claro e funcione no celular; larguras das colunas no Excel; onde exatamente a lógica de juntar títulos repetidos fica no importador.
