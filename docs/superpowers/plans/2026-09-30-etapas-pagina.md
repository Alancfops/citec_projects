# Página do projeto e resumo das etapas — Plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans (escolhido pelo usuário). Steps use checkbox (`- [ ]`) syntax.

**Goal:** `/projetos/:id` direto vira uma página completa do projeto (linha do tempo + cards com botões de estado); o painel lateral vira um resumo (barra de progresso + lista compacta editável + "Abrir projeto").

**Architecture:** `ProjetosController#show` decide pela requisição: frame `painel` → resumo; direta → página. Os dois blocos de etapas têm ids próprios e são substituídos inteiros pelo Turbo Stream de `EtapasController#update` (alvos ausentes são ignorados). Sem mudança no banco.

**Tech Stack:** Rails 8.1, Hotwire, Tailwind v4, Minitest.

**Spec:** `docs/superpowers/specs/2026-09-30-etapas-design.md` (seção "Revisão 2").

## Global Constraints

- Sem observação por etapa; sem migration.
- Paleta travada (skill `frontend-citec`): cores de estado = `EtapasHelper::CLASSES_ESTADO`; pontos/marcadores: pendente `bg-zinc-300`, em andamento `bg-secondary`, em revisão `bg-accent`, concluída `bg-green-600` (decorativos, o texto do estado vem junto).
- Mobile-first; `make test` verde e `make lint` limpo ao fim de cada tarefa.
- TDD: teste falhando antes do código.

## Review Focus

1. Recarregar a página com o painel aberto (URL `/projetos/:id`) → página completa, sem erro e sem o quadro. (Task 2)
2. Trocar estado na página completa: a linha do tempo, os cards, o progresso e a pílula de status mudam juntos. (Task 3)
3. Marcar "Não finalizado" na página completa atualiza a pílula (antes só o painel era atualizado). (Task 3)
4. Estado inválido forjado: a mensagem aparece junto da etapa certa nos dois blocos, e nada muda. (Task 3)
5. "Voltar ao quadro" preserva busca, filtro e página. (Task 2)

---

### Task 1: Progresso e cores de marcador

**Files:** Modify `app/models/etapa.rb`, `app/models/projeto.rb`, `app/helpers/etapas_helper.rb`; Test `test/models/projeto_test.rb`, `test/helpers/etapas_helper_test.rb`

**Produces:** `Etapa#concluida?`, `Projeto#etapas_concluidas -> Integer` (conta nas etapas carregadas, para exibição), `EtapasHelper#classes_ponto(estado) -> String`.

- [ ] Testes (falhando):

```ruby
# test/models/projeto_test.rb
  test "etapas_concluidas conta as etapas concluídas" do
    assert_equal 5, projeto_chamado("Identifica foto").etapas_concluidas
    assert_equal 0, projeto_chamado("Biomedcells 2.0").etapas_concluidas
  end

# test/helpers/etapas_helper_test.rb
  test "pontos das etapas usam a cor de cada estado" do
    assert_equal "bg-zinc-300", classes_ponto("pendente")
    assert_equal "bg-secondary", classes_ponto("em_andamento")
    assert_equal "bg-accent", classes_ponto("em_revisao")
    assert_equal "bg-green-600", classes_ponto("concluida")
    assert_equal "bg-zinc-300", classes_ponto("desconhecido")
  end
```

- [ ] Implementar: `def concluida? = estado == "concluida"` em `Etapa`; `def etapas_concluidas = etapas.count(&:concluida?)` em `Projeto` (antes de `devs_texto`); em `EtapasHelper`, `CLASSES_PONTO = { "pendente" => "bg-zinc-300", "em_andamento" => "bg-secondary", "em_revisao" => "bg-accent", "concluida" => "bg-green-600" }.freeze` e `def classes_ponto(estado) = CLASSES_PONTO.fetch(estado, CLASSES_PONTO["pendente"])`.
- [ ] `bin/rails test test/models/projeto_test.rb test/helpers/etapas_helper_test.rb` → PASS. Commit "Etapas: contagem de concluídas e cores dos marcadores".

---

### Task 2: Página completa e painel de resumo

**Files:**
- Modify: `app/controllers/projetos_controller.rb` (`show`), `app/views/projetos/show.html.erb`, `app/views/projetos/_detalhe.html.erb`, `test/controllers/projetos_controller_test.rb`
- Create: `app/views/projetos/_pagina.html.erb`, `app/views/etapas/_resumo.html.erb`, `app/views/etapas/_pagina.html.erb`, `app/views/etapas/_trilha.html.erb`, `app/views/etapas/_cartao.html.erb`
- Delete: `app/views/etapas/_etapa.html.erb` (substituído pelo resumo e pelo cartão)

**Consumes:** Task 1; `projetos/_status`; `campos_detalhe`; `classes_estado`.
**Produces:** partials `etapas/resumo` e `etapas/pagina` com locals `projeto:` e `etapa_com_erro: nil`; ids `dom_id(projeto, :etapas_resumo)` e `dom_id(projeto, :etapas_pagina)`.

Estrutura das views (ids/atributos que os testes conferem):
- `etapas/_resumo`: `<section id=dom_id(projeto,:etapas_resumo) aria-labelledby="etapas-titulo">` → `h3#etapas-titulo` "Etapas", texto "N de 5", barra `div[role=progressbar][aria-valuenow=N][aria-valuemax=5]` (preenchimento `bg-green-600`, largura N/5), `ol` com 5 `li`: ponto (`classes_ponto`), `label` com o nome, `form[data-controller=envio-automatico]` com `select[name='etapa[estado]']` pequeno (`classes_estado`), mensagem de erro se `etapa_com_erro` for a etapa.
- `etapas/_pagina`: `<section id=dom_id(projeto,:etapas_pagina) aria-labelledby="etapas-pagina-titulo">` → `h2` "Etapas" + "N de 5 concluídas", `render "etapas/trilha"`, grid de `render "etapas/cartao"` (1 coluna; `sm:grid-cols-2`).
- `etapas/_trilha`: `ol[aria-label="Linha do tempo das etapas"]` com 5 `li`; marcador circular numerado (`classes_ponto`; ✓ quando concluída), nome e rótulo do estado; horizontal em `md:` (flex-row, traço entre marcadores), vertical no celular.
- `etapas/_cartao`: `article` com `h3` "N · Nome", estado + "atualizado em" (se `alterada?`), `form` para `projeto_etapa_path(projeto, etapa, @filtros||{})` com 4 `button[name='etapa[estado]'][value=…]` (`f.button`), o atual com `aria-pressed="true"` e `classes_estado`, os outros neutros; mensagem de erro se `etapa_com_erro`.
- `projetos/_pagina`: header (marca + divisor + link "Projetos" para o quadro), `main` com `a` "← Voltar ao quadro <semestre>" para `quadro_path(projeto.quadro, @filtros)`, `h1` com o nome, grid `lg:grid-cols-[minmax(0,1fr)_320px]`: `render "etapas/pagina"` e `aside` com `render "projetos/status"`, `dl` de `campos_detalhe` e link "Editar".
- `projetos/_detalhe` (painel): status, `render "etapas/resumo"`, `link_to "Abrir projeto", projeto_path(projeto), data: { turbo_frame: "_top" }, class: "botao-primario w-full"`, dados, Editar.
- `projetos/show`: `turbo_frame_request?` → `turbo_frame_tag "painel"` com o detalhe; senão `render "projetos/pagina"`.
- Controller: `def show = @filtros = filtros_atuais` (sem carregar o quadro).

- [ ] Testes (falhando) — em `test/controllers/projetos_controller_test.rb`, **substituir** "link direto renderiza o quadro do projeto com o painel aberto", "acesso direto ao projeto com filtro mostra o quadro filtrado atrás do painel", "acesso direto ao projeto pagina o quadro de trás com links para o quadro" e "detalhe mostra o status, o botão de não finalizado e as 5 etapas em ordem" por:

```ruby
  test "link direto abre a página completa do projeto, sem o quadro" do
    projeto = projeto_chamado("AgilPlack")
    get projeto_path(projeto)
    assert_response :success
    assert_select "turbo-frame#tabela", 0
    assert_select "turbo-frame#painel", 0
    assert_select "h1", "AgilPlack"
    assert_select "a[href='#{quadro_path(projeto.quadro)}']", /Voltar ao quadro 2026\.1/
    assert_select "ol[aria-label='Linha do tempo das etapas'] li", 5
    assert_select "##{dom_id(projeto, :etapas_pagina)}", /5 de 5 concluídas/
    assert_select "##{dom_id(projeto, :etapas_pagina)} article", 5
    assert_select "##{dom_id(projeto, :etapas_pagina)} button[name='etapa[estado]']", 20
    assert_select "##{dom_id(projeto, :etapas_pagina)} button[aria-pressed=true][value=concluida]", 5
    assert_select "##{dom_id(projeto, :status)} span", "Concluído"
    assert_select "a[href='#{edit_projeto_path(projeto)}']", "Editar"
  end

  test "página completa volta ao quadro mantendo busca e página" do
    projeto = projeto_chamado("Identifica foto")
    get projeto_path(projeto, q: "foto", page: "2")
    assert_select "a[href='#{quadro_path(projeto.quadro, q: 'foto', page: '2')}']", /Voltar ao quadro/
  end

  test "painel mostra resumo das etapas com progresso e botão para abrir o projeto" do
    projeto = projeto_chamado("Biomedcells 2.0")
    get projeto_path(projeto), headers: FRAME
    assert_select "turbo-frame#painel ##{dom_id(projeto, :status)} button", "Marcar como não finalizado"
    assert_select "##{dom_id(projeto, :etapas_resumo)} [role=progressbar][aria-valuenow='0'][aria-valuemax='5']"
    assert_select "##{dom_id(projeto, :etapas_resumo)} form[data-controller=envio-automatico] select[name='etapa[estado]']", 5
    rotulos = css_select("##{dom_id(projeto, :etapas_resumo)} li label").map { |label| label.text.strip }
    assert_equal Etapa::ROTULOS_NOME.values, rotulos
    assert_select "a[href='#{projeto_path(projeto)}'][data-turbo-frame=_top]", "Abrir projeto"
    assert_select "select[name='projeto[status]']", 0
  end
```

  e, no teste "marcar e retomar não finalizado…", acrescentar após o primeiro `patch`:

```ruby
    assert_turbo_stream action: "replace", target: "status_projeto_#{projeto.id}" do
      assert_select "button", "Retomar projeto"
    end
```

  (esse último fica vermelho até a Task 3). Rodar `bin/rails test test/controllers/projetos_controller_test.rb` → FAIL.
- [ ] Implementar views e `show` conforme a estrutura acima; apagar `etapas/_etapa.html.erb` e ajustar `etapas/update.turbo_stream.erb` provisoriamente para os novos partials (Task 3 fecha isso).
- [ ] `bin/rails test test/controllers/projetos_controller_test.rb` → PASS, exceto a asserção de status do "marcar e retomar" (Task 3). Commit "Página completa do projeto e painel de resumo das etapas".

---

### Task 3: Respostas Turbo Stream para as duas visões

**Files:** Modify `app/views/etapas/update.turbo_stream.erb`, `app/views/projetos/update.turbo_stream.erb`, `app/controllers/etapas_controller.rb`, `test/controllers/etapas_controller_test.rb`

- [ ] Testes (falhando) — em `test/controllers/etapas_controller_test.rb`, substituir as asserções sobre `etapa_#{etapa.id}` por:

```ruby
  # no teste "trocar o estado atualiza card, status do painel, linha e contadores":
    assert_turbo_stream action: "replace", target: "etapas_resumo_projeto_#{projeto.id}" do
      assert_select "option[selected][value=em_revisao]"
    end
    assert_turbo_stream action: "replace", target: "etapas_pagina_projeto_#{projeto.id}" do
      assert_select "button[aria-pressed=true][value=em_revisao]"
      assert_select "p", /atualizado em/
    end

  # no teste "mantém busca e página nos links que voltam":
    assert_turbo_stream action: "replace", target: "etapas_resumo_projeto_#{projeto.id}" do
      assert_select "form[action='#{projeto_etapa_path(projeto, etapa, filtros)}']"
    end

  # no teste "estado inválido responde 422…":
    assert_turbo_stream action: "replace", target: "etapas_pagina_projeto_#{projeto.id}", status: :unprocessable_content do
      assert_select "p", /não é válido/, count: 1
    end
    assert_turbo_stream action: "replace", target: "etapas_resumo_projeto_#{projeto.id}", status: :unprocessable_content do
      assert_select "p", /não é válido/, count: 1
    end
```

  (a asserção `assert_no_match(/status_projeto_/, …)` continua). Rodar → FAIL.
- [ ] `etapas/update.turbo_stream.erb`: substituir os dois blocos (`etapas/resumo` e `etapas/pagina`, com `etapa_com_erro: (@etapa if @etapa.errors.any?)`); se sem erro, também status, linha e contadores. `projetos/update.turbo_stream.erb`: acrescentar `turbo_stream.replace dom_id(@projeto, :status), partial: "projetos/status", locals: { projeto: @projeto }`. No `EtapasController`, recarregar o projeto com as etapas (`@projeto.reload` já zera o cache; as partials leem `projeto.etapas`).
- [ ] `make test` → PASS. Commit "Turbo Stream atualiza o resumo e a página do projeto".

---

### Task 4: Acabamento visual, docs e revisão

- [ ] `frontend-design:frontend-design` + `frontend-citec` para o capricho visual (linha do tempo, cartões, barra); capturas headless em 375/768/1280 da página e do painel; ajustar o que for preciso; `make test`.
- [ ] `docs/prd.md` RF12 e `docs/requisitos.md`: mencionar a página completa e o painel de resumo.
- [ ] `make test`, `make lint`, brakeman; revisão final da branch por revisor novo; commit.
