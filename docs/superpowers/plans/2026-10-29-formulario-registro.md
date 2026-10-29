# Formulário de registro de software na janela do projeto — plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Na janela de um projeto concluído, enviar o .docx do "Roteiro Registro de Software" do NIT, conferir uma prévia e, ao confirmar, guardar os dados do software e os autores, completar os nomes dos devs e anexar o arquivo automaticamente.

**Architecture:** Um leitor puro (`app/Registro/LeitorFormulario`) transforma o .docx em um `FormularioLido`. Uma classe pura (`app/Registro/CruzamentoAutores`) decide quem é dev. O modelo `RegistroSoftware` (1:1 com `Projeto`, tabela `registros_software`) guarda o resultado, e `Projeto::aplicarFormularioRegistro` grava tudo numa transação. O componente Livewire `FormularioRegistro` faz o fluxo escolher → prévia → confirmado dentro de `quadro/painel`.

**Tech Stack:** Laravel 13, Livewire 4, PHP 8.4 (`ZipArchive` + `DOMDocument`, sem dependência nova), PostgreSQL 16 (`jsonb`), PHPUnit, Blade + Tailwind.

**Spec:** `docs/superpowers/specs/2026-10-29-formulario-registro-design.md`

## Global Constraints

- Só `.docx`. Outra extensão recebe: "Envie o formulário em Word (.docx)."
- Tamanho máximo: `Anexo::MAXIMO_KB` (20 MB).
- CPF, telefone e e-mail **nunca** são lidos para a memória do resultado nem gravados.
- A seção só aparece com `$projeto->status === 'concluido'` (o mesmo critério de `scopeEmRegistro`).
- Comparação de rótulos e nomes por `ColunasProjeto::normalizar`.
- Datas: `d/m/Y`, `d/m/y` e `d-m-Y`; ilegível → `null` + aviso `Data da criação: “<texto>” não é uma data`.
- Erro geral quando nenhum rótulo é achado: "Esse arquivo não parece o formulário de registro do NIT."
- Aviso de substituição: "Vai substituir o formulário atual (<nome>, enviado em dd/mm/aaaa)."
- Etiqueta do anexo: "Formulário de registro".
- Textos da UI em português; comentários no estilo do código vizinho (curtos, em português).
- Rodar `make test` (paralelo) no fim de cada tarefa.

## Review Focus

- **Formulário em branco** (só os rótulos, sem valores nem autores): deve dar prévia válida, com "não preenchido" em tudo e sem autores; confirmar não pode quebrar. → teste na Tarefa 1 e na Tarefa 3.
- **Linhas vazias na tabela de autores** (o modelo vem com uma linha em branco): devem ser puladas, não viram autor "". → teste na Tarefa 1.
- **Projeto sem devs** (`devs_responsaveis = []`): todos viram "autor", e Dev(s) continua vazio. → teste na Tarefa 2.
- **Projeto apagado ou desconcluído entre a prévia e a confirmação**: a confirmação não grava nada. → teste na Tarefa 3.
- **.docx corrompido ou zip sem `word/document.xml`**: deve cair no erro geral, não em exceção. → teste na Tarefa 1.

---

### Task 1: Ler o .docx

**Files:**
- Create: `app/Registro/LeitorFormulario.php`, `app/Registro/FormularioLido.php`
- Create: `tests/Concerns/MontaFormularioDocx.php` (trait de teste que monta um .docx mínimo)
- Test: `tests/Feature/Registro/LeitorFormularioTest.php`

**Interfaces:**
- Produces:
  - `FormularioLido` (só propriedades públicas):
    - `array $dados`, com as chaves `nome_software, resumo, campo_atuacao, tipo_programa, data_criacao (?string Y-m-d), data_publicacao (?string Y-m-d), linguagem, hash, versao_hash`, todas `?string`;
    - `list<array{nome: string, qualificacao: ?string}> $autores`;
    - `list<string> $avisos`;
    - `?string $erroGeral`.
  - `LeitorFormulario::ler(string $caminho): FormularioLido`
  - `LeitorFormulario::ROTULOS` — `chave => prefixo normalizado` (ex.: `'campo_atuacao' => 'campo de atuacao'`), usado também para os rótulos da tela via `LeitorFormulario::TITULOS` (`chave => 'Campo de atuação'`).
  - Trait `MontaFormularioDocx::formularioDocx(array $paragrafos, array $linhasAutores = [], bool $comCabecalhoAutores = true): UploadedFile`. Cada parágrafo vira um `w:p`. A tabela tem o cabeçalho `Nome | CPF | Qualificação | E-mail | Telefone` mais as linhas dadas. A tabela entra logo depois do parágrafo que começa com "Autores".

- [ ] **Step 1: Write the failing tests**

```php
public function test_le_campos_no_mesmo_paragrafo_e_nos_seguintes(): void
{
    $lido = $this->ler([
        'Roteiro Registro de Software',
        'Nome do Software: Identifica Foto',
        'Resumo do que o software faz:', 'Reconhece rostos.', 'Funciona offline.',
        'Campo de Atuação do software (ver arquivo campo_de_aplicacao.pdf): IF-01',
        'Tipo de Programa (tipo_de_programa.pdf): AP-01',
        'Data da Criação: 03/02/2026', 'Data da Publicação: 5/3/26',
        'Linguagem de programação utilizada: PHP, JavaScript',
        'Código Hash: abc123', 'Versão do código hash: SHA-512',
        'Autores: Nome, CPF, Qualificação/profissão, E-mail, Telefone',
        'Links de Apoio:', 'https://www.gov.br/inpi/...',
    ], [['Bia Rocha Lima', '000.000.000-00', 'Estudante', 'bia@x.com', '(82) 9999-0000']]);

    $this->assertNull($lido->erroGeral);
    $this->assertSame('Identifica Foto', $lido->dados['nome_software']);
    $this->assertSame("Reconhece rostos.\nFunciona offline.", $lido->dados['resumo']);
    $this->assertSame('IF-01', $lido->dados['campo_atuacao']);
    $this->assertSame(['2026-02-03', '2026-03-05'], [$lido->dados['data_criacao'], $lido->dados['data_publicacao']]);
    $this->assertSame('SHA-512', $lido->dados['versao_hash']);
    $this->assertSame([['nome' => 'Bia Rocha Lima', 'qualificacao' => 'Estudante']], $lido->autores);
}

public function test_cpf_email_e_telefone_nao_saem_do_leitor(): void
// serialize($lido) não contém '000.000.000-00', 'bia@x.com' nem '9999-0000'

public function test_formulario_em_branco_e_valido_e_vazio(): void
// os rótulos sem valor, a tabela só com o cabeçalho e uma linha de células vazias:
// erroGeral null, todos os dados null exceto versao_hash, autores []

public function test_data_ilegivel_vira_aviso(): void
// 'Data da Criação: março de 2025' → data_criacao null;
// avisos == ['Data da criação: “março de 2025” não é uma data']

public function test_arquivo_que_nao_e_o_formulario(): void
// parágrafos ['Ata da reunião', 'Pauta: x'] → erroGeral == 'Esse arquivo não parece o formulário de registro do NIT.'

public function test_zip_quebrado_nao_lanca_excecao(): void
// UploadedFile::fake()->createWithContent('f.docx', 'não é zip') → mesmo erroGeral
```

- [ ] **Step 2: Run to verify they fail** — `php artisan test --filter=LeitorFormularioTest`. Expected: FAIL, "Class App\Registro\LeitorFormulario not found".

- [ ] **Step 3: Implement `LeitorFormulario::ler`**

Abra com `ZipArchive` (falha → erro geral) e carregue `word/document.xml` com `DOMDocument` + `DOMXPath` (namespace `w`). Percorra os filhos de `w:body` na ordem:
- **`w:p`:** o texto é a junção dos `w:t`. Se o texto normalizado começa com um prefixo de `ROTULOS`, esse campo vira o atual, e o texto depois do primeiro `:` é o começo do valor. Se não, o parágrafo não vazio é acrescentado ao campo atual com `\n`. O rótulo "Autores" e o "Links de Apoio" encerram o campo atual e não guardam valor.
- **`w:tbl`:** a primeira linha é o cabeçalho. Ache as colunas `nome` e `qualificacao` pelo cabeçalho normalizado (`qualificacao` casa por prefixo) e ignore todas as outras. As linhas com nome vazio são puladas.

Valor vazio vira `null`. Corte cada valor em 5000 caracteres. Erro geral quando nenhum prefixo de `ROTULOS` é encontrado.

- [ ] **Step 4: Run to verify they pass** — mesmo comando. Expected: PASS.

- [ ] **Step 5: Commit** — `rtk git add app/Registro tests/Concerns tests/Feature/Registro && rtk git commit -m "Leitor do formulário de registro de software (.docx)"`

---

### Task 2: Guardar e cruzar os autores

**Files:**
- Create: `database/migrations/2026_10_29_130000_create_registros_software_table.php`
- Create: `app/Models/RegistroSoftware.php`, `app/Registro/CruzamentoAutores.php`
- Modify: `app/Models/Projeto.php` (relação `registroSoftware(): HasOne`, método `aplicarFormularioRegistro`)
- Test: `tests/Feature/Registro/CruzamentoAutoresTest.php`, `tests/Feature/Models/RegistroSoftwareTest.php`

**Interfaces:**
- Consumes: `FormularioLido` (Task 1).
- Produces:
  - Tabela `registros_software`:
    - `id`;
    - `projeto_id` (unique, FK `projetos` com cascade);
    - `anexo_id` (nullable, FK `anexos` com `nullOnDelete`);
    - colunas `string`/`text` nullable para cada chave de `FormularioLido::$dados` (`resumo` é `text`, as datas são `date`);
    - `autores jsonb default '[]'`;
    - `timestamps`.
  - `RegistroSoftware`: casts `autores => array`, `data_criacao/data_publicacao => date`; `projeto(): BelongsTo`; `anexo(): BelongsTo`.
  - `CruzamentoAutores::cruzar(array $devs, array $autores): array` → `['autores' => list<array{nome, qualificacao, dev: bool}>, 'trocas' => array<string devAntigo, string nomeNovo>, 'avisos' => list<string>]`
  - `Projeto::aplicarFormularioRegistro(FormularioLido $lido, UploadedFile $arquivo): RegistroSoftware`

- [ ] **Step 1: Write the failing tests**

```php
// CruzamentoAutoresTest
public function test_dev_casa_por_todas_as_palavras_sem_acento(): void
{
    $r = (new CruzamentoAutores)->cruzar(['Ana', 'joão souza', 'Caio'],
        [['nome' => 'Ana Beatriz Lima', 'qualificacao' => null], ['nome' => 'João Pedro Souza', 'qualificacao' => null], ['nome' => 'Prof. Reis', 'qualificacao' => 'Professor']]);
    $this->assertSame(['Ana' => 'Ana Beatriz Lima', 'joão souza' => 'João Pedro Souza'], $r['trocas']);
    $this->assertSame([true, true, false], array_column($r['autores'], 'dev'));
}

public function test_ambiguo_nao_troca_e_avisa(): void
// devs ['Ana'], autores 'Ana Lima' e 'Ana Souza' → trocas [], os dois dev=false,
// avisos == ['Não deu para saber qual autor é Ana.']

public function test_projeto_sem_devs_todos_sao_autores(): void
// devs [] → trocas [], todos dev=false, avisos []

// RegistroSoftwareTest (projeto 'Identifica foto', devs ['Bia Rocha'], concluído)
public function test_aplicar_grava_dados_troca_dev_e_anexa_o_arquivo(): void
// lido com autores Bia Rocha Lima + Prof. Reis →
//   devs_responsaveis == ['Bia Rocha Lima']; registroSoftware->nome_software preenchido;
//   autores com dev [true,false]; anexo existe em $projeto->anexos com nome do arquivo;
//   registroSoftware->anexo_id == esse anexo; Storage tem o arquivo; NÃO há chaves cpf/email/telefone no jsonb

public function test_segundo_formulario_substitui_dados_e_anexo_mas_nao_os_outros_anexos(): void
// anexa um 'outro.pdf' comum; aplica form1, depois form2 → anexos == ['outro.pdf', 'form2.docx'];
//   arquivo de form1 sumiu do disco; registros_software tem 1 linha com os dados do form2
```

- [ ] **Step 2: Run to verify they fail** — `php artisan test --filter='CruzamentoAutoresTest|RegistroSoftwareTest'`. Expected: FAIL (classe ou tabela inexistente).

- [ ] **Step 3: Migration, model and `CruzamentoAutores::cruzar`.** Um dev casa com um autor quando o conjunto de palavras normalizadas do dev está contido no do autor. Se um dev casa com mais de um autor, ou um autor com mais de um dev, nada daquele par é trocado e entra o aviso `Não deu para saber qual autor é <dev>.`

- [ ] **Step 4: `Projeto::aplicarFormularioRegistro`** — numa `DB::transaction`:
  1. cruza `devs_responsaveis` com `$lido->autores` e aplica as trocas mantendo a ordem;
  2. `updateOrCreate` do registro com `$lido->dados` e `autores`;
  3. se o registro já tinha anexo, `$anexoAntigo->substituirArquivo($arquivo)`; senão, `anexarArquivo($arquivo)` e grava `anexo_id`;
  4. `saveQuietly` do projeto.

  O arquivo antigo só sai do disco depois do save, como `Anexo::substituirArquivo` já faz.

- [ ] **Step 5: Run to verify they pass**, then `make test`. Expected: PASS.

- [ ] **Step 6: Commit** — `rtk git commit -m "Registro de software: guardar formulário, cruzar autores com os devs"`

---

### Task 3: Seção "Registro de software" na janela do projeto

**Files:**
- Create: `app/Livewire/FormularioRegistro.php`, `resources/views/livewire/formulario-registro.blade.php`
- Modify: `resources/views/quadro/painel.blade.php`: na coluna da direita, depois de `anexos-projeto`, `@if ($aberto->status === 'concluido') <livewire:formulario-registro :projeto="$aberto" :key="'formulario-registro-'.$aberto->id" /> @endif`
- Modify: `resources/views/livewire/anexos-projeto.blade.php`: etiqueta "Formulário de registro" no anexo cujo id é `$projeto->registroSoftware?->anexo_id`
- Modify: `app/Livewire/AnexosProjeto.php`: ouvir `formulario-registro-enviado` para atualizar a lista
- Test: `tests/Feature/Telas/FormularioRegistroTest.php`

**Interfaces:**
- Consumes: `LeitorFormulario::ler`, `LeitorFormulario::TITULOS`, `CruzamentoAutores::cruzar`, `Projeto::aplicarFormularioRegistro`, `Projeto::registroSoftware`.
- Produces: o componente `FormularioRegistro`, com:
  - `#[Locked] Projeto $projeto`;
  - `$arquivo` (upload);
  - `#[Locked] string $etapa` (`ver | previa`);
  - os arrays travados da prévia (`dados`, `autores`, `avisos`, `erroGeral`, `trocas`);
  - `updatedArquivo()`, `confirmar()`, `cancelar()`.

  O upload temporário fica guardado entre a prévia e a confirmação: ele só é apagado em `confirmar`/`cancelar`. Ao confirmar, o componente dispara `formulario-registro-enviado`.

- [ ] **Step 1: Write the failing tests**

```php
public function test_secao_so_aparece_em_projeto_concluido(): void
// pagina do quadro com ?projeto=<Identifica foto> → '#registro-software' 1; com um projeto em andamento → 0

public function test_previa_nao_grava_e_confirmar_grava(): void
// set('arquivo', formularioDocx(...)) → assertSet('etapa','previa'); RegistroSoftware::count() == 0;
// html tem '#previa-registro' com 'Bia Rocha → Bia Rocha Lima' e 'Prof. Reis' marcado 'autor';
// call('confirmar') → count 1, etapa 'ver', '#registro-software' mostra 'Identifica Foto' e a linguagem; evento disparado

public function test_extensao_errada(): void
// 'f.pdf' → assertHasErrors(['arquivo']) com 'Envie o formulário em Word (.docx).'

public function test_erro_geral_nao_deixa_confirmar(): void
// docx sem rótulos → mensagem de erro geral; não há botão Confirmar; call('confirmar') não grava

public function test_formulario_em_branco_pode_ser_confirmado(): void
// prévia mostra 'não preenchido'; confirmar cria o registro sem autores

public function test_aviso_de_substituicao_e_etiqueta_no_anexo(): void
// já aplicado form1 (enviado em 15/10/2026, a data fixa dos testes) → prévia do form2 mostra
// 'Vai substituir o formulário atual (form1.docx, enviado em 15/10/2026).';
// lista de anexos mostra a etiqueta 'Formulário de registro' só no anexo do formulário

public function test_projeto_desconcluido_antes_de_confirmar_nao_grava(): void
// prévia feita; projeto muda para 'em_andamento'; call('confirmar') → count 0
```

- [ ] **Step 2: Run to verify they fail** — `php artisan test --filter=FormularioRegistroTest`.

- [ ] **Step 3: Component + view.** Siga o padrão de `ImportarProjetos` e da sua view (prévia com `details`, botões `.botao-acao` para Confirmar e `.botao-secundario` para Cancelar) e o cartão branco com borda de `anexos-projeto`.
  - **Modo "ver":** lista definida (`dl`) com os títulos de `TITULOS`, as datas em `d/m/Y`, e os autores com o selo "dev" (`bg-primary-100 text-primary-700`) ou "autor" (slate). Sem registro, mostra uma frase curta e o botão "Enviar formulário (.docx)". Com registro, o botão vira "Enviar outro formulário".
  - **Confirmar:** confere de novo que o projeto existe e está concluído; se não estiver, volta para "ver" sem gravar.
  - **Visual:** mobile-first. Abra a janela no celular e no computador, no tema claro e no escuro, antes de seguir.

- [ ] **Step 4: Run to verify they pass**, then `make test`.

- [ ] **Step 5: Code review** — rode `code-review` no diff (pedido pela skill `frontend-citec`) e corrija o que for confirmado.

- [ ] **Step 6: Commit** — `rtk git commit -m "Seção Registro de software na janela do projeto: prévia e confirmação do formulário"`
