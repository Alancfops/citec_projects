# Importação/exportação dos dois modelos e semestre vigente pela data — plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** importar o modelo de planilha "TCC 2026-2", exportar o quadro e o registro com as colunas dos dois modelos (CSV/Excel/PDF institucional com as logos), avisando o que vai sair, e calcular o semestre vigente pela data.

**Architecture:** tudo em cima do que já existe em `app/Planilhas` (`ColunasProjeto`, `ImportadorProjetos`, `ExportadorProjetos`, `ResultadoImportacao`), `ExportacaoController` e nos componentes Livewire `QuadroProjetos`/`RegistroProjetos`/`ImportarProjetos`. O importador passa a agrupar as linhas por título antes de validar. O exportador recebe as colunas e o resumo do filtro já montados pelo controller.

**Tech Stack:** Laravel 13, Livewire 4, PHPUnit 12 (paratest), OpenSpout 5, barryvdh/laravel-dompdf, Tailwind v4, PostgreSQL 16 local (porta 5433).

**Spec:** `docs/superpowers/specs/2026-10-26-importacao-exportacao-design.md`

## Global Constraints

- TDD obrigatório: o teste que falha vem antes do código (`backend-citec`). Rode a suíte com `make test`.
- Views seguem `frontend-citec`: paleta travada, tokens semânticos, mobile-first. O PDF usa hex da marca (`#4A6296`, `#1C3569`, `#F5F7FC`, `#EEF2FA`), como o PDF atual.
- **Nenhum dado real** em teste ou commit. `docs/TCC 2026-2.xlsx` está no `.gitignore` e não pode ser commitado nem lido pelos testes.
- Contato nunca aparece em exportação.
- CSV continua com BOM UTF-8, separador `;` e `ColunasProjeto::semFormula` em toda célula. Excel também passa por `semFormula`.
- Nenhuma dependência nova no `composer.json`/`package.json`.
- Commits terminam com `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`. Use `rtk git ...`.

## Review Focus

1. **Exportar → reimportar o mesmo arquivo do quadro.** Mesmo com a linha de resumo no topo, todos os projetos voltam como "já existentes", sem erro e sem coluna ignorada. Teste na Task 3.
2. **Planilha com TIPO, mas o primeiro aluno de um título repetido está numa linha "Artigo".** Essa linha não pode abrir o grupo nem entrar em Dev(s). Teste na Task 4.
3. **Dois alunos com o mesmo nome em grafias diferentes** ("Thiago" / "thiago ") no mesmo título ou já em Dev(s). Não pode duplicar. Teste na Task 5.
4. **Virada de semestre:** em 01/07, o vigente passa a ser AAAA.2 e é criado sozinho. Um quadro futuro já criado não vira o vigente antes da hora. Teste na Task 1.
5. **Aviso de exportação com filtro que zera a lista** ("Vai exportar 0 de 19 projetos"). O link "semestre inteiro" continua lá, e o arquivo sai só com o cabeçalho. Teste na Task 7.

---

### Task 1: Semestre vigente pela data

**Files:**
- Modify: `app/Models/Quadro.php` (`vigente`, `vigenteOuCriar`, `proximoSemestreSugerido`)
- Modify: `resources/views/livewire/quadro-projetos.blade.php:8`, `resources/views/livewire/registro-projetos.blade.php:4` (`$vigente = $quadros->first()` → o vigente da data)
- Modify: `tests/TestCase.php` (`setUp`: `$this->travelTo(Carbon::parse('2026-10-15 10:00'))` antes do seed, para a suíte toda ter 2026.2 como vigente)
- Test: `tests/Feature/Models/QuadroVigenteTest.php` (novo)

**Interfaces:**
- Produces: `Quadro::vigente(): ?self` (quadro de `semestrePara(today())`, ou null se não existe); `Quadro::vigenteOuCriar(): self` (o da data, criado com `createOrFirst` se faltar); `Quadro::proximoSemestreSugerido(): string` (seguinte ao **mais recente existente**: `recentesPrimeiro()->first()?->proximoSemestre() ?? semestrePara(today())`). `ehVigente()` continua usando `vigente()`.

- [ ] **Step 1: Escrever os testes que falham** em `QuadroVigenteTest`:
  - `test_vigente_e_o_semestre_da_data_mesmo_com_um_futuro_criado`: cria `2027.1`, `travelTo('2026-10-26')` → `Quadro::vigente()->semestre === '2026.2'` e `vigenteOuCriar()->semestre === '2026.2'`.
  - `test_semestre_da_data_que_nao_existe_e_criado_ao_abrir`: `travelTo('2027-01-05')` → `vigente()` é null, `vigenteOuCriar()->semestre === '2027.1'`, `Quadro::where('semestre','2027.1')->count() === 1`. Chamar de novo não duplica.
  - `test_virada_em_julho`: `travelTo('2026-06-30')` → `vigenteOuCriar()->semestre === '2026.1'`; `travelTo('2026-07-01')` → `'2026.2'`.
  - `test_proximo_sugerido_segue_o_mais_recente_existente`: com 2026.1, 2026.2 e 2027.1 existindo → `'2027.2'`.
  - `test_raiz_abre_o_vigente_da_data_e_nao_o_futuro`: cria `2027.1`, `get(route('raiz'))` mostra "2026.2" como semestre aberto (`assertSeletor` no título da página, como em `CabecalhoTest`).
- [ ] **Step 2:** `make test` → os novos falham (vigente devolve 2027.1).
- [ ] **Step 3: Implementar** as três funções em `Quadro` e trocar `$vigente` nas duas views por `\App\Models\Quadro::vigente()`. Fixar a data no `TestCase::setUp`.
- [ ] **Step 4:** `make test` → tudo verde (inclusive `MenuLateralTest` e `CabecalhoTest`, que dependem do vigente).
- [ ] **Step 5: Commit** `Semestre vigente pela data da máquina`.

---

### Task 2: Colunas dos dois modelos na exportação do quadro (CSV/Excel) com linha de resumo

**Files:**
- Modify: `app/Planilhas/ColunasProjeto.php`
- Modify: `app/Http/Controllers/ExportacaoController.php` (`projetos`, `modelo`, `descreverFiltros`)
- Modify: `app/Planilhas/ExportadorProjetos.php` (`csv`, `xlsx` recebem `?string $resumo`; larguras novas)
- Test: `tests/Feature/ExportacaoTest.php` (atualizar `CABECALHO` e as asserções de linha; novos testes)

**Interfaces:**
- Produces:
  - `ColunasProjeto::CAMPOS` = `['nome' => 'Projeto', 'devs_texto' => 'Dev(s)', 'professor_cliente' => 'Professor(a)', 'aluno_solicitante' => 'Aluno solicitante', 'curso_setor_solicitante' => 'Curso', 'orientador' => 'Orientador']`. Status e etapa ficam fora de `CAMPOS`.
  - `ColunasProjeto::cabecalho(bool $comSemestre = true, string $ultima = 'Status'): array` → `['Semestre', 'Projeto', 'Dev(s)', 'Professor(a)', 'Aluno solicitante', 'Curso', 'Orientador', $ultima]`. Sem semestre, tira o primeiro.
  - `ColunasProjeto::linha(Projeto $p, bool $comSemestre = true, bool $registro = false): array`. A última célula é `rotuloStatus()` ou `rotuloEtapaRegistro()`.
  - `ExportacaoController::descreverFiltros(array $filtros): string` continua igual. Novo `private resumo(Quadro $quadro, int $exportados, int $total, string $filtros, string $titulo): string`, que monta `"{$titulo} {$quadro}. {$exportados} de {$total} projetos. {$filtros}"`, ou `"... {$total} projetos."` sem filtro (`"1 projeto"` no singular).
  - `ExportadorProjetos::csv(array $linhas, string $nomeArquivo, ?string $resumo = null)` e `xlsx(array $linhas, string $nomeArquivo, string $nomeAba = 'Projetos', ?string $resumo = null)`. Com resumo, a primeira linha do arquivo é `[$resumo]` (no Excel, em itálico); o cabeçalho vem logo abaixo.
  - O modelo de importação (`modelo`) usa `cabecalho(comSemestre: false)` e uma linha de exemplo fictícia com 7 valores, **sem** resumo.
- Consumes: `Quadro::vigente()` (Task 1) não é necessário aqui.

- [ ] **Step 1: Atualizar/escrever os testes que falham** em `ExportacaoTest`:
  - `CABECALHO = ['Semestre', 'Projeto', 'Dev(s)', 'Professor(a)', 'Aluno solicitante', 'Curso', 'Orientador', 'Status']`.
  - `test_csv_traz_resumo_cabecalho_e_uma_linha_por_projeto_do_semestre`: `$linhas[0] === ['Projetos do semestre 2026.2. 12 projetos.']`, `$linhas[1] === CABECALHO`, `count === 14`. A linha de "Inclusão digital…" é `['2026.2', <nome>, 'João Lima, Rafa Torres', 'Tacy', 'Carlos Silva', 'Sistemas de Informação', 'Tacy', 'Em andamento']`; confira contra o seed.
  - `test_resumo_conta_o_filtrado_sobre_o_total_e_descreve_o_filtro`: com `status=concluido`, `$linhas[0][0]` começa com `'Projetos do semestre 2026.2. '`, contém `' de 12 projetos. '` e `'Status: Concluído'`.
  - `test_exportacao_nao_tem_contato_finalidade_observacao_nem_etapas`: nenhum título do cabeçalho está em `['Contato', 'Finalidade', 'Observação', 'Requisitos', 'Transferido de']`.
  - Ajustar `test_excel_tem_as_mesmas_colunas_e_linhas` (linha 1 = resumo, linha 2 = cabeçalho) e `test_modelo_de_importacao_em_csv_e_excel` (cabeçalho sem Semestre e sem resumo).
- [ ] **Step 2:** `make test` → falham.
- [ ] **Step 3: Implementar** as interfaces acima. Os títulos novos já caem em sinônimos existentes depois de normalizados: "Dev(s)" vira `devs`, "Professor(a)" vira `professora`, "Aluno solicitante" vira `alunosolicitante`, "Curso" vira `curso`, "Projeto" vira `projeto`. `SINONIMOS` só ganha uma chave nova, `'etapa_registro' => ['etapadoregistro', 'etapaderegistro']`, reconhecida e ignorada na importação (spec §3). `interpretar` não lê esse campo. Rode `campoDoTitulo` em cada título de `cabecalho()` e `cabecalho(ultima: 'Etapa do registro')`: nenhum pode devolver null.
- [ ] **Step 4:** `make test` → verde.
- [ ] **Step 5: Commit** `Exportação do quadro com as colunas dos dois modelos e resumo do filtro`.

---

### Task 3: Importação acha o cabeçalho nas primeiras linhas (arquivo exportado é reimportável)

**Files:**
- Modify: `app/Planilhas/ImportadorProjetos.php` (`analisar`)
- Test: `tests/Feature/ImportacaoTest.php`

**Interfaces:**
- Consumes: `ColunasProjeto::campoDoTitulo` com os sinônimos da Task 2.
- Produces: `analisar()` procura o cabeçalho entre as **5 primeiras linhas**: a primeira cuja lista de `campoDoTitulo` contenha `'nome'`. As linhas de dados começam depois dela, e os números de linha na prévia continuam sendo o da planilha (1-based). Sem cabeçalho, a mensagem de `errosGerais` passa a ser `'A planilha precisa de uma coluna “Nome do projeto” (ou “Projeto”/“Título”) nas primeiras linhas.'`.

- [ ] **Step 1: Testes que falham:**
  - `test_cabecalho_depois_de_linha_de_resumo_e_achado`: `[['Projetos do semestre 2026.2. 1 projeto.'], ['Projeto', 'Dev(s)'], ['App X', 'Ana']]` → 1 novo, `linha === 3`.
  - `test_arquivo_exportado_do_quadro_reimporta_sem_erro_nem_coluna_ignorada`: faz `get(route('quadros.exportar', [2026.2, 'csv']))`, sobe o conteúdo em `ImportarProjetos` com `quadro` 2026.2 (via `Livewire::test(...)->set('arquivo', $this->csv($conteudo))`). Esperado: `novos === []`, `erros === []`, `colunasIgnoradas === []`, `count(existentes) === 12`. Repita com `xlsx`.
  - Atualizar `test_sem_coluna_de_nome_e_um_erro_geral` para a mensagem nova.
- [ ] **Step 2:** `make test` → falham.
- [ ] **Step 3: Implementar** a busca do cabeçalho em `analisar`.
- [ ] **Step 4:** `make test` → verde.
- [ ] **Step 5: Commit** `Importação acha o cabeçalho abaixo da linha de resumo`.

---

### Task 4: Modelo "TCC": coluna TIPO, Artigo fora, Aluno vira Dev(s), finalidade TCC

**Files:**
- Modify: `app/Planilhas/ColunasProjeto.php` (`SINONIMOS`: `'tipo' => ['tipo']`)
- Modify: `app/Planilhas/ImportadorProjetos.php` (`analisar`, `interpretar`)
- Test: `tests/Feature/ImportacaoTest.php`

**Interfaces:**
- Produces: em `analisar`, quando `'tipo'` está entre as colunas (`$temTipo`):
  - a linha com TIPO normalizado `'artigo'` é **pulada antes de tudo**: não é erro, não aparece em nenhuma lista e não entra em agrupamento;
  - TIPO `''` ou `'projeto'` segue; qualquer outro valor vira erro da linha `"Tipo: “{$valor}” não é Projeto nem Artigo"`;
  - a coluna mapeada para `aluno_solicitante` passa a valer como `devs_texto` (se a planilha também tiver Dev(s), os dois se juntam);
  - finalidade vazia vira `'tcc'`.
  - Sem coluna TIPO, nada muda.

- [ ] **Step 1: Testes que falham** (dados fictícios, mesmo layout de `docs/TCC 2026-2.xlsx`: `['ALUNO', 'TIPO', 'TÍTULO', 'ORIENTADOR']`):
  - `test_modelo_tcc_le_so_projetos_e_ignora_artigos_sem_mencionar`: linhas Projeto, Artigo, Projeto → 2 novos, `erros === []`, `existentes === []`, nenhum nome de artigo em lugar nenhum do resultado.
  - `test_modelo_tcc_aluno_vai_para_devs_e_finalidade_e_tcc`: `['Maria Souza', 'Projeto', 'App X', 'Carlos']` → `devs_texto === 'Maria Souza'`, `aluno_solicitante === null`, `finalidade === 'tcc'`, `orientador === 'Carlos'`.
  - `test_modelo_tcc_tipo_vazio_conta_como_projeto_e_tipo_desconhecido_e_erro`: `''` → novo; `'Resumo'` → erro com `'Tipo: “Resumo” não é Projeto nem Artigo'`.
  - `test_sem_coluna_tipo_aluno_continua_aluno_solicitante`: `['Projeto', 'Aluno']` → `aluno_solicitante` preenchido, `devs_texto === null`.
  - `test_le_xlsx_do_modelo_tcc_so_a_primeira_aba`: gera um xlsx com OpenSpout com aba "TCC" (2 projetos) e aba "Pré-Banca" (linhas com cabeçalho `Aluno|Tema|...`) → só os 2 projetos.
- [ ] **Step 2:** `make test` → falham.
- [ ] **Step 3: Implementar.**
- [ ] **Step 4:** `make test` → verde.
- [ ] **Step 5: Commit** `Importa o modelo TCC: só projetos, aluno como dev, finalidade TCC`.

---

### Task 5: Títulos repetidos viram um projeto; alunos novos entram em projeto existente

**Files:**
- Modify: `app/Planilhas/ResultadoImportacao.php` (nova lista `atualizados`; `novos` ganha `linhas`)
- Modify: `app/Planilhas/ImportadorProjetos.php` (`analisar`, `importar`)
- Modify: `app/Livewire/ImportarProjetos.php` (propriedade `#[Locked] public array $atualizados`; `importar()` grava novos **e** atualizados; `recomecar` limpa)
- Modify: `resources/views/livewire/importar-projetos.blade.php` (contador e lista "Vão ganhar alunos"; botão habilita com novos **ou** atualizados)
- Test: `tests/Feature/ImportacaoTest.php`

**Interfaces:**
- Produces:
  - `ResultadoImportacao::$novos`: cada item tem `linhas: list<int>` (todas as linhas juntadas) além de `linha` (a primeira).
  - `ResultadoImportacao::$atualizados`: `list<array{linhas: list<int>, id: int, nome: string, devs: list<string>}>`, só os alunos que faltam.
  - `ImportadorProjetos::importar(Quadro $quadro, array $novos, array $atualizados = []): array{importados: int, atualizados: int}`. **A assinatura muda**: hoje devolve `int`. Atualize `ImportarProjetos` e os testes que usam o retorno.
- Regras (spec §1):
  - Agrupar por `ColunasProjeto::normalizar(nome)` **depois** de interpretar cada linha. Linha com erro fica sozinha em `erros` e não entra no grupo.
  - Os campos do grupo vêm do primeiro valor preenchido, na ordem da planilha. Dev(s) é a união sem repetir, comparando com `normalizar`, mantendo a ordem e a grafia da primeira ocorrência.
  - Grupo cujo nome já existe no semestre: os devs que faltam (comparados com `normalizar` contra `explode(',', devs_texto)` do existente) vão para `atualizados`. Se não falta nenhum, vai para `existentes` (com a primeira linha).
  - `importar` relê o projeto existente dentro da transação e só acrescenta os devs que ainda faltam (alguém pode ter editado entre a prévia e a confirmação), com `saveQuietly()`. Nenhum outro campo é tocado.
- View: a terceira célula do resumo vira quatro (novos · ganham alunos · já existem · erros). A lista "Vão ganhar alunos (N)" mostra `"{nome}: + {devs, separados por vírgula}"` e `"linhas 3, 5"`. A frase do botão: `Importar` + "N projetos" e/ou "e atualizar M".

- [ ] **Step 1: Testes que falham:**
  - `test_titulo_repetido_vira_um_projeto_com_os_devs_juntos`: modelo TCC com `['Ana','Projeto','App X','Carlos']`, `['Bia','Projeto','app x ','']`, `['ana','Projeto','App X','']` → 1 novo, `devs_texto === 'Ana, Bia'`, `orientador === 'Carlos'`, `linhas === [2, 3, 4]`.
  - `test_linha_com_erro_no_grupo_fica_sozinha_nos_erros`: segunda linha do grupo com TIPO `'Xyz'` → grupo com 1 dev, `erros[0]['linha'] === 3`.
  - `test_artigo_com_mesmo_titulo_nao_entra_no_grupo`: Artigo "App X" com aluno "Caio" antes do Projeto "App X" de "Ana" → `devs_texto === 'Ana'`.
  - `test_projeto_existente_ganha_so_os_alunos_que_faltam`: no 2026.2, um projeto do seed com Dev(s) "João Lima, Rafa Torres". A planilha traz o mesmo nome com "joão lima" e "Thiago". Esperado: `atualizados[0]['devs'] === ['Thiago']` e `existentes === []`. Depois de `importar`: `devs_texto === 'João Lima, Rafa Torres, Thiago'`, com `orientador`/`status` iguais a antes.
  - `test_projeto_existente_sem_aluno_novo_continua_ja_existente`.
  - `test_importar_nao_duplica_aluno_acrescentado_entre_previa_e_confirmacao`: depois da prévia, atualiza o projeto com "Thiago" manualmente; `importar` → "Thiago" aparece uma vez só.
  - `test_previa_mostra_quem_vai_ganhar_alunos_e_confirmar_atualiza` (Livewire): `assertSee('Vão ganhar alunos (1)')`, `assertSee('+ Thiago')`, `call('importar')` → `assertSee('1 projeto atualizado')`.
  - Ajustar `test_projeto_que_ja_existe_no_semestre_ou_repetido_na_planilha_e...` e `test_importar_*` ao novo retorno.
- [ ] **Step 2:** `make test` → falham.
- [ ] **Step 3: Implementar** o resultado, o importador, o componente e a view (view: `frontend-citec`, mobile-first; `wire:key` em `atualizado-{id}`).
- [ ] **Step 4:** `make test` → verde.
- [ ] **Step 5: Commit** `Importação junta títulos repetidos e acrescenta alunos a projetos existentes`.

---

### Task 6: PDF institucional (modelo B) com as logos, para quadro e registro

**Files:**
- Create: `public/logo-cesmac.png` (cópia de `~/Downloads/Rectangle 49.png`)
- Create: `public/logo-citec-pdf.png` (rasterizar `public/logo-cesmac-citec.svg` a 4× (≈136×128 px), fundo transparente, com uma venv temporária fora do projeto e `cairosvg`; ver CLAUDE.md sobre `pip`)
- Modify: `resources/views/exportacao/pdf.blade.php` (reescrita)
- Modify: `app/Planilhas/ExportadorProjetos.php` (`pdf`)
- Test: `tests/Feature/ExportacaoTest.php`

**Interfaces:**
- Produces: `ExportadorProjetos::pdf(Collection $projetos, Quadro $quadro, string $titulo, string $resumo, bool $registro, string $nomeArquivo): Response`. A view recebe `projetos`, `quadro`, `titulo` ("Projetos do semestre 2026.2" / "Registro de software · 2026.2"), `resumo` (ex.: "4 de 19 projetos · Status: Concluído", ou "19 projetos") e `registro`. Depois de `loadView`, numere as páginas com `->getDomPDF()->getCanvas()->page_text(...)`: "Página {PAGE_NUM} de {PAGE_COUNT}" no canto inferior direito, fonte DejaVu Sans 7, cinza `#71717a`.
- Layout (mockup aprovado em `.superpowers/brainstorm/46965-1793013221/content/pdf-layout.html`, opção B). A4 deitado, branco. Cabeçalho numa `<table class="cabecalho">` de três células: CESMAC (`altura 30px`) à esquerda; no centro, `h1` com o título em `#1C3569` e `.sub` cinza com "CITEC · Centro de Inovação e Tecnologia · {resumo}"; à direita, o selo CITEC (`altura 38px`). Embaixo, `border-bottom: 3px solid #4A6296`. Tabela `table.projetos`: `thead` com `display: table-header-group`, fundo `#4A6296` e texto branco; linhas pares em `#F5F7FC`. Colunas: Projeto (negrito, 24%), Dev(s), Professor(a), Aluno solicitante, Curso, Orientador e a última (pílula de status no quadro, texto simples no registro). Rodapé fixo à esquerda: "Gerado em dd/mm/aaaa às hh:mm". Logos em base64, como hoje.

- [ ] **Step 1: Testes que falham** (substituem `test_pdf_monta_a_tabela_com_titulo_e_os_projetos`):
  - `test_pdf_tem_as_duas_logos_titulo_e_resumo`: renderiza a view com 12 projetos e `resumo = '3 de 12 projetos · Status: Concluído'` → `assertSeletor($html, 'img[alt="CESMAC"]', 1)`, `assertSeletor($html, 'img[alt="CITEC"]', 1)`, `h1` casa `/Projetos do semestre 2026\.2/`, o HTML contém o resumo e `table.projetos tbody tr` tem 12 linhas.
  - `test_pdf_colunas_sem_contato_e_com_aluno_solicitante`: os `th` são `['Projeto', 'Dev(s)', 'Professor(a)', 'Aluno solicitante', 'Curso', 'Orientador', 'Status']`.
  - `test_pdf_do_registro_tem_etapa_do_registro`: `registro = true` → o último `th` é `'Etapa do registro'` e não há `.pilula`.
  - `test_pdf_para_imprimir` continua (`%PDF`).
- [ ] **Step 2:** `make test` → falham.
- [ ] **Step 3: Implementar** a view, o `pdf()` e as logos; ajustar a chamada no `ExportacaoController::projetos` com `titulo`/`resumo` (o mesmo texto do resumo da Task 2, sem o título no início).
- [ ] **Step 4:** `make test` → verde. Abra `projetos-2026.2.pdf` gerado pelo servidor de dev (`make start`, porta 3001) e confira se as logos aparecem e se o cabeçalho da tabela se repete numa lista longa (filtro vazio no 2026.2).
- [ ] **Step 5: Commit** `PDF institucional com logos do CESMAC e do CITEC`.

---

### Task 7: Exportar o registro e avisar o que vai sair (quadro e registro)

**Files:**
- Modify: `routes/web.php` (nova rota `quadros.registro.exportar`: `GET /quadros/{quadro}/registro/exportar/{formato}`, `whereIn('formato', ['csv','xlsx','pdf'])`)
- Modify: `app/Http/Controllers/ExportacaoController.php` (novo `registro(Request, Quadro, string $formato, ExportadorProjetos)`)
- Create: `resources/views/partials/aviso-exportacao.blade.php` (o `<details>` de Exportar, com o aviso e os links, usado nas duas telas)
- Modify: `resources/views/livewire/quadro-projetos.blade.php:29-41` (troca o `<details>` pelo partial)
- Modify: `resources/views/livewire/registro-projetos.blade.php` (botão Exportar com o partial)
- Modify: `app/Livewire/QuadroProjetos.php`, `app/Livewire/RegistroProjetos.php` (passar à view `exportaveis: int`, o total da lista com os filtros atuais **sem paginação**, e `totalSemestre: int`)
- Test: `tests/Feature/ExportacaoTest.php`, `tests/Feature/Telas/RegistroTest.php`, `tests/Feature/Telas/PainelTest.php` (ou onde hoje se testa o menu de exportar)

**Interfaces:**
- Consumes: `cabecalho(..., ultima: 'Etapa do registro')`, `linha(..., registro: true)` (Task 2); `pdf(...)` (Task 6); `resumo(...)` (Task 2).
- Produces:
  - `ExportacaoController::registro`: `$quadro->projetos()->getQuery()->emRegistro()->buscar($q)->naEtapaDoRegistro($etapa)->ordenarPor('nome', 'asc')->with(['quadro'])->get()`, com o total = `emRegistro()->count()`. Os filtros descritos são `Busca: “…”` e `Etapa: {rótulo}`. Arquivos `registro-{semestre}.{csv,xlsx,pdf}`; título "Registro de software · {semestre}" no PDF e "Registro de software {semestre}." no resumo da planilha.
  - Partial `aviso-exportacao` com os parâmetros `rota` (nome da rota), `parametros` (array com `quadro` e os filtros), `exportaveis`, `total`, `quadro`, `filtrado` (bool) e `descricaoFiltros` (string). O texto é exatamente:
    - filtrado: `Vai exportar <strong>{exportaveis} de {total} projetos</strong> de {quadro}, filtrados por {descricaoFiltros}.` + link `Exportar o semestre inteiro`, que abre uma segunda lista com os mesmos 3 formatos sem filtros (ou os 3 formatos repetidos com rótulo "semestre inteiro").
    - sem filtro: `Vai exportar <strong>os {total} projetos</strong> de {quadro}.` (`o 1 projeto` no singular)
    - depois: `Planilha do Excel (.xlsx)`, `CSV (.csv)`, `PDF para imprimir (.pdf)`.
  - Para a descrição dos filtros nas views, extraia `descreverFiltros` para um método estático público reaproveitável, `ExportacaoController::descreverFiltros(array $filtros): string`, ou leve-o para `ColunasProjeto`. Fica a critério de quem implementa, desde que o PDF, a planilha e o aviso usem o mesmo texto.

- [ ] **Step 1: Testes que falham:**
  - `test_exporta_o_registro_em_csv_com_etapa_do_registro`: no 2026.2, o cabeçalho é `cabecalho(ultima: 'Etapa do registro')`, só os projetos `emRegistro()`, e o arquivo se chama `registro-2026.2.csv`.
  - `test_exportacao_do_registro_respeita_busca_e_etapa`: `etapa=documentacao` → só os projetos nessa etapa; o resumo contém `'Etapa: Documentação'`.
  - `test_pdf_e_excel_do_registro`: `%PDF` e xlsx legível.
  - `test_aviso_sem_filtro_mostra_o_total` (quadro, `get(raiz)`): HTML contém `'Vai exportar'` e `'os 12 projetos'`.
  - `test_aviso_com_filtro_mostra_parcial_e_link_do_semestre_inteiro` (Livewire `QuadroProjetos` com `status=concluido`): contém `' de 12 projetos'`, `'Status: Concluído'` e um link `quadros.exportar` **sem** `status` na query.
  - `test_aviso_com_filtro_que_zera_a_lista` (Review Focus 5): `q='zzzz'` → `'0 de 12 projetos'`, e o CSV desse link sai com resumo + cabeçalho e nenhuma linha.
  - `test_registro_tem_botao_exportar_com_aviso`.
- [ ] **Step 2:** `make test` → falham.
- [ ] **Step 3: Implementar** rota, controller, partial (mobile-first; o painel do `<details>` cabe em 320 px de largura) e as contagens nos componentes.
- [ ] **Step 4:** `make test` → verde. Confira no navegador (`make start`, porta 3001), no celular e no desktop, o aviso nas duas telas, com e sem filtro.
- [ ] **Step 5: Commit** `Exportação do registro e aviso do que vai ser exportado`.

---

### Task 8: Documentação

**Files:**
- Modify: `docs/requisitos.md` (seção "Importar/exportar CSV, Excel e PDF", linhas ~70-75, e a regra do vigente)
- Modify: `docs/prd.md:74` (tirar "aguarda a planilha modelo")
- Modify: `README.md` (status e uma seção curta "Importar e exportar")
- Modify: `.claude/skills/backend-citec/SKILL.md` e `docs/traducoes/skills/backend-citec.md` (uma linha no Stack: vigente = semestre da data)

- [ ] **Step 1: Escrever** (em português, no tom dos documentos atuais):
  - os dois modelos aceitos; Artigo não é lido; abas de banca ignoradas; títulos repetidos viram um projeto; alunos novos entram em projeto existente sem mexer em outros campos; Aluno → Dev(s) só no modelo com TIPO;
  - **a exportação segue a busca e os filtros da tela**, com o aviso antes de baixar e o resumo no arquivo, e o exemplo de levantamento: *"filtre por finalidade ou status e exporte para ver quais tipos de projeto mais saem no semestre"*;
  - colunas exportadas (sem contato) e o PDF com as logos;
  - vigente = semestre da data da máquina; semestres futuros podem ser criados antes da hora;
  - a importação no registro fica para quando o setor tiver um modelo próprio.
- [ ] **Step 2:** `make test` → verde (nada de código mudou, só confirmação).
- [ ] **Step 3: Commit** `Documenta importação/exportação dos dois modelos e o vigente pela data`.
