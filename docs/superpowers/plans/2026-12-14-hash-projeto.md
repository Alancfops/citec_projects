# Hash do projeto — plano de implementação

> **Execução neste projeto:** Task 1 com o subagente `backend-dev`, depois Task 2 com o `frontend-dev` (nunca em
> paralelo: usam os mesmos bancos de teste). A conversa principal revisa, roda a suíte e cuida do git.

**Objetivo:** campo "Hash" (texto livre) nos projetos concluídos, para quem edita projetos, e coluna Hash na exportação.

**Arquitetura:** coluna `hash` nula em `projetos`; componente Livewire `HashProjeto` na janela do projeto (mostra só
com status `concluido`, atualiza com `etapas-alteradas`); `ColunasProjeto` ganha a coluna Hash junto com Matrículas.

**Stack:** Laravel 13, Livewire 4, PHPUnit, PostgreSQL.

**Spec:** `docs/superpowers/specs/2026-12-14-hash-projeto-design.md`

## Restrições globais

- Ver e editar: só `Gate::allows('editar_projetos')`. Sem isso o componente não renderiza nada e `salvar()` dá 403.
- Texto livre, `trim`, vazio → `null`, máximo **500** caracteres. Sem validação de formato.
- Rótulo exato da coluna exportada: `Hash`. Fica logo depois de `Matrículas` (antes de `Status`), só quando
  `comMatriculas` é verdadeiro.
- O modelo de importação (`ExportacaoController::modelo`) **não** ganha a coluna Hash; a importação ignora a coluna.
- Sem recado automático ao salvar o hash.

## Foco da revisão

1. Projeto reaberto (etapa reaberta depois de concluído): a seção some, mas o valor continua no banco.
2. Projeto concluído pelo kanban/etapas com a janela aberta: a seção aparece sem recarregar a página.
3. Planilha importada com uma coluna "Hash": não grava nem dá erro.
4. Perfil Desenvolvedor/Cliente chamando `salvar` direto (requisição Livewire forjada): 403, nada gravado.
5. Hash só com espaços: grava `null`.

---

### Task 1: Backend — coluna, componente e exportação (`backend-dev`)

**Arquivos:**
- Criar: `database/migrations/2026_12_14_120000_adiciona_hash_aos_projetos.php` (`text('hash')->nullable()`)
- Modificar: `app/Models/Projeto.php` (`hash` no `$fillable`)
- Criar: `app/Livewire/HashProjeto.php` + view mínima `resources/views/livewire/hash-projeto.blade.php` (a
  marcação final é da Task 2)
- Modificar: `app/Planilhas/ColunasProjeto.php` (`cabecalho()`/`linha()`: `Hash` depois de Matrículas)
- Testes: `tests/Feature/Telas/HashProjetoTest.php`, casos novos em `tests/Feature/ExportacaoTest.php` e
  `tests/Feature/ImportacaoTest.php`

**Interfaces (produz):**
- `HashProjeto`: `#[Locked] public Projeto $projeto`, `public bool $editando = false`, `public ?string $hash`;
  métodos `editar(): void`, `cancelar(): void`, `salvar(): void`; `#[On('etapas-alteradas')] atualizar(): void`
  (recarrega o projeto). A view recebe `$visivel` (concluído e pode editar).
- `ColunasProjeto::HASH = 'Hash'`.

- [ ] **Passo 1: testes falhando** — em `HashProjetoTest`:
  - `test_citec_salva_o_hash_de_um_projeto_concluido` (grava o texto, com trim)
  - `test_hash_so_com_espacos_vira_nulo`
  - `test_hash_acima_de_500_caracteres_e_recusado`
  - `test_secao_nao_aparece_em_projeto_nao_concluido` e `test_secao_aparece_quando_as_etapas_concluem`
    (dispara `etapas-alteradas` depois de concluir)
  - `test_reabrir_o_projeto_esconde_mas_mantem_o_hash`
  - `test_sem_editar_projetos_nao_ve_nem_salva` (perfil desenvolvedor: nada renderizado, `salvar` → 403)

  Em `ExportacaoTest`: coluna `Hash` com o valor para quem edita; ausente para quem não edita; o modelo de importação
  sem `Hash`. Em `ImportacaoTest`: planilha com coluna `Hash` importa sem erro e não grava hash.
- [ ] **Passo 2:** rodar os testes novos e ver falhar.
- [ ] **Passo 3:** implementar migração, model, componente e colunas.
- [ ] **Passo 4:** `vendor/bin/pint` e `make test` verdes.

### Task 2: Frontend — seção "Hash" na janela (`frontend-dev`)

**Arquivos:**
- Modificar: `resources/views/livewire/hash-projeto.blade.php`
- Modificar: `resources/views/quadro/painel.blade.php` — `<livewire:hash-projeto :projeto="$aberto"
  :key="'hash-'.$aberto->id" />` na coluna da direita, depois de `confirmacoes-cliente`

**Interfaces (consome):** as da Task 1, sem mudar nomes.

- [ ] **Passo 1:** seção no padrão visual das outras (cartão com título "Hash"): sem hash, texto "Nenhum hash
  registrado." e botão "Adicionar hash"; com hash, o valor em fonte mono quebrando linha (`break-all`) e botão
  "Editar"; editando, campo de texto, "Salvar" e "Cancelar", com o erro de validação embaixo. Claro e escuro,
  celular primeiro.
- [ ] **Passo 2:** os testes da Task 1 continuam verdes; `make test`.
