# Publicações — plano de implementação

> **Execução neste projeto:** Tasks 1 e 2 com o `backend-dev`, Task 3 com o `frontend-dev`, uma depois da outra
> (mesmos bancos de teste). A conversa principal revisa, roda a suíte e cuida do git e dos documentos.

**Objetivo:** aba "Publicações" (só CITEC) com os projetos concluídos e a situação de publicação/registro de cada um,
exportável em PDF (com logos) e Excel; e o fluxo de etapas sem "Publicação".

**Arquitetura:** tabela `publicacoes` 1:1 com `projetos`; componente Livewire `Publicacoes` em `/publicacoes`, Gate
`ver_publicacoes` (= `ehCitec()`); exportação reaproveitando `ExportadorProjetos`/PDF do quadro. A etapa sai de
`Etapa::NOMES` com migração de dados.

**Stack:** Laravel 13, Livewire 4, PHPUnit, PostgreSQL, openspout, dompdf.

**Spec:** `docs/superpowers/specs/2026-12-14-publicacoes-design.md`

## Restrições globais

- Chaves de situação: `sim`, `nao`, `nao_publicavel`, `abandonado`, `suspenso`, `doado`, `aguardando_teste`,
  `recusado`, `incompativel`; rótulos exatamente como no spec. Motivo só com `recusado`/`incompativel` (opcional, ≤255),
  apagado nas outras.
- Registro: `solicitado`, `registrado`, `nao_registravel`; `registro_numero` obrigatório com `registrado` (≤50),
  apagado nos outros.
- Tudo da aba (rota, ações Livewire, exportação) exige `ver_publicacoes`; sem ele, 403.
- A aba lista só projetos com `status = 'concluido'`, de todos os semestres; semestre = `quadro` atual do projeto.
- Nenhum status de projeto piora na migração; "Não finalizado" é preservado.

## Foco da revisão

1. Projeto reaberto: some da aba, mas a linha de `publicacoes` fica; volta ao concluir.
2. Trocar Recusado → Sim: o motivo some do banco (não fica "motivo fantasma").
3. Professora/aluno chamando a ação Livewire de salvar ou a URL de exportação: 403, nada gravado.
4. Planilha antiga com coluna "Publicação" importa sem erro.
5. Projeto em "Não finalizado" com Validação concluída continua "Não finalizado" depois da migração.

---

### Task 1: Tirar a etapa Publicação (`backend-dev`)

**Arquivos:** `app/Models/Etapa.php`, `app/Support/PreviaAcessos.php`, `app/Planilhas/ColunasProjeto.php` (+ o que
mais ler/escrever colunas de etapa: importador/exportador), `database/seeders/*`, nova migração
`database/migrations/2026_12_14_130000_remove_etapa_publicacao.php`, `docs/requisitos.md` (regra das etapas, uma
frase), testes existentes que contam 5 etapas.

**Produz:** `Etapa::NOMES = ['requisitos', 'design', 'desenvolvimento', 'validacao']`; nenhuma chave `publicacao` em
lugar nenhum de `app/`.

- [ ] **Testes falhando:** migração apaga as etapas `publicacao` e conclui quem só faltava ela; mantém "Não
  finalizado"; quem tem `etapa_validacao` conclui pelo kanban (`moverPara(null)`) e pela janela; conta personalizada
  só com `etapa_publicacao` fica sem `etapa_publicacao` e sem `mudar_etapas`; importar planilha com coluna
  "Publicação" não dá erro nem coluna ignorada listada; exportação/modelo sem "Publicação".
- [ ] **Implementar** (a migração mexe nas permissões jsonb das contas personalizadas e recalcula o status pelo
  método do modelo; `down` recria a etapa conforme o spec).
- [ ] **Views com "5" fixo NÃO são desta task** (Task 3), mas exponha o que elas precisam (ex.: `count(Etapa::NOMES)`).
- [ ] `vendor/bin/pint`, `make test` verde.

### Task 2: Publicações — dados, aba e exportação (`backend-dev`)

**Arquivos:**
- Migração `2026_12_14_140000_create_publicacoes_table.php` (campos do spec; `projeto_id` único, `cascadeOnDelete`)
- `app/Models/Publicacao.php` (constantes `SITUACOES` e `REGISTROS` chave→rótulo, `COM_MOTIVO = ['recusado',
  'incompativel']`, regras de validação, `rotuloCompleto(string $campo): ?string` para a exportação — "Recusado
  (motivo)", número quando registrado); `Projeto::publicacao(): HasOne`
- `app/Livewire/Publicacoes.php` + view mínima `resources/views/livewire/publicacoes.blade.php` (marcação final na
  Task 3)
- `routes/web.php`: `GET /publicacoes` (nome `publicacoes`) e `GET /publicacoes/exportar/{formato}` (`xlsx|pdf`, nome
  `publicacoes.exportar`), dentro do grupo `auth`+`conta`, com `can:ver_publicacoes`
- `AppServiceProvider`: `Gate::define('ver_publicacoes', fn (Usuario $u) => $u->ehCitec())`
- Exportação: método novo no `ExportacaoController` (ou controller próprio) usando o `ExportadorProjetos`; o PDF
  pode ganhar uma view própria `resources/views/exportacao/publicacoes-pdf.blade.php` com o mesmo cabeçalho de logos
  (a marcação final fica com a Task 3, mas tem que sair funcional e com as duas logos)
- Testes: `tests/Feature/Telas/PublicacoesTest.php`, `tests/Feature/ExportacaoPublicacoesTest.php`

**Produz para a Task 3** (componente `Publicacoes`): `$semestre` (filtro, `''` = todos) e `$q` (busca) na query
string; `?int $editando` (id do projeto em edição); campos do formulário `$form = ['android' =>, 'android_motivo' =>,
..., 'registro' =>, 'registro_numero' =>]`; métodos `editar(int $projetoId)`, `cancelar()`, `salvar()`; a view
recebe `$projetos` (paginado, com `publicacao` e `quadro` carregados), `$semestres` (para o filtro) e a contagem
exportável.

- [ ] **Testes falhando:** só concluídos aparecem (de vários semestres); ordem semestre desc + nome; filtro por
  semestre e busca sem acento; salvar cria a linha; Recusado com motivo grava, trocar para Sim apaga o motivo;
  Registrado sem número é recusado; trocar Registrado → Solicitado apaga o número; projeto reaberto some e a linha
  fica; professora recebe 403 na rota, na ação `salvar` e na exportação; exportação xlsx com as colunas do spec e
  os rótulos completos; PDF responde 200 com `application/pdf`.
- [ ] **Implementar.**
- [ ] `vendor/bin/pint`, `make test` verde.

### Task 3: Telas (`frontend-dev`)

**Arquivos:** `resources/views/livewire/publicacoes.blade.php`, `resources/views/partials/menu-lateral.blade.php`
(link "Publicações" depois de "Painel de dados", `@can('ver_publicacoes')`, ícone no padrão dos outros),
`resources/views/exportacao/publicacoes-pdf.blade.php` (acabamento), `resources/views/projetos/cartao.blade.php` e
`resources/views/quadro/painel.blade.php` (trocar o "5" fixo pela quantidade de etapas).

- [ ] Tabela no computador e cartões no celular, como o spec descreve: pílulas de situação (cores da paleta, uma
  cor por grupo: publicado / não / problema), motivo em texto menor, edição por linha com selects, motivo e número
  aparecendo só quando a situação pede (Alpine ou `wire:model.live`), filtros de semestre e busca, botão Exportar
  (PDF/Excel) no padrão da janela de exportar do quadro. Claro e escuro.
- [ ] `make test` verde (não quebrar os testes das Tasks 1 e 2).
