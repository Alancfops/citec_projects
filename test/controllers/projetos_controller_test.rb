require "test_helper"

class ProjetosControllerTest < ActionDispatch::IntegrationTest
  FRAME = { "Turbo-Frame" => "painel" }.freeze

  test "detalhe via frame traz só o painel com todos os campos" do
    projeto = projeto_chamado("Inclusão digital e o apoio à tomada de decisão p/ microempreendedores de Maceió (Plat. Web + I.A.)")
    get projeto_path(projeto), headers: FRAME
    assert_response :success
    assert_select "turbo-frame#painel h2", /Inclusão digital/
    assert_select "turbo-frame#tabela", count: 0
    assert_select "dt", "Aluno solicitante"
    assert_select "dd", "Carlos Silva"
    assert_select "dd", "João Lima, Rafa Torres"
    assert_select "a[href='#{edit_projeto_path(projeto)}']", "Editar"
  end

  test "campo vazio no detalhe aparece como traço" do
    get projeto_path(projeto_chamado("S/N")), headers: FRAME
    assert_select "dd span", text: "—"
  end

  test "painel aberto via frame mantém filtros na URL de fechar" do
    projeto = projeto_chamado("Identifica foto")
    get projeto_path(projeto, q: "sist"), headers: FRAME
    assert_response :success
    assert_select "[data-painel-url-fechar-value*='q=sist']"
  end

  test "projeto inexistente responde 404" do
    get projeto_path(id: 999)
    assert_response :not_found
  end

  test "novo projeto abre formulário vazio no painel" do
    quadro = quadro_do_semestre("2026.2")
    get new_quadro_projeto_path(quadro), headers: FRAME
    assert_response :success
    assert_select "turbo-frame#painel h2", "Novo projeto"
    assert_select "form[action='#{quadro_projetos_path(quadro)}'] input[name='projeto[nome]']"
    assert_select "input[name='projeto[devs_texto]']"
  end

  test "cria projeto como não iniciado e atualiza tabela, contadores e painel" do
    quadro = quadro_do_semestre("2026.2")
    antes = quadro.projetos.size
    post quadro_projetos_path(quadro), as: :turbo_stream,
      params: { projeto: { nome: "App Novo", professor_cliente: "Lima", devs_texto: "Ana, João" } }
    assert_response :success
    novo = Projeto.all.find { |p| p.nome == "App Novo" }
    assert_equal "nao_iniciado", novo.status
    assert_equal quadro.id, novo.quadro_id
    assert_equal %w[Ana João], novo.devs_responsaveis
    assert_turbo_stream action: "append", target: "projetos-linhas" do
      assert_select "a", text: /App Novo/
    end
    assert_turbo_stream action: "remove", target: "vazio"
    assert_turbo_stream action: "update", target: "contador_todos" do
      assert_select "template", (antes + 1).to_s
    end
    assert_turbo_stream action: "update", target: "painel" do
      assert_select "h2", "App Novo"
    end
  end

  test "criar ignora status enviado e começa como não iniciado" do
    quadro = quadro_do_semestre("2026.2")
    post quadro_projetos_path(quadro), as: :turbo_stream,
      params: { projeto: { nome: "App Status", status: "concluido" } }
    assert_response :success
    novo = Projeto.all.find { |p| p.nome == "App Status" }
    assert_equal "nao_iniciado", novo.status
  end

  test "criar sem nome devolve 422 com erro no campo" do
    post quadro_projetos_path(quadro_do_semestre("2026.2")),
      headers: FRAME.merge("Accept" => "text/vnd.turbo-stream.html, text/html"),
      params: { projeto: { nome: "" } }
    assert_response :unprocessable_content
    assert_select "turbo-frame#painel", /não pode ficar em branco/
  end

  test "editar com nome em branco devolve 422 com erro no campo" do
    projeto = projeto_chamado("Identifica foto")
    patch projeto_path(projeto),
      headers: FRAME.merge("Accept" => "text/vnd.turbo-stream.html, text/html"),
      params: { projeto: { nome: "" } }
    assert_response :unprocessable_content
    assert_select "turbo-frame#painel", /não pode ficar em branco/
  end

  test "editar abre formulário preenchido" do
    projeto = projeto_chamado("Identifica foto")
    get edit_projeto_path(projeto), headers: FRAME
    assert_select "turbo-frame#painel h2", "Editar projeto"
    assert_select "input[name='projeto[nome]'][value='Identifica foto']"
    assert_select "input[name='projeto[devs_texto]'][value='Bia Rocha']"
  end

  test "atualiza campos e substitui a linha" do
    projeto = projeto_chamado("Identifica foto")
    patch projeto_path(projeto), as: :turbo_stream, params: { projeto: { orientador: "Prof. Reis" } }
    assert_response :success
    assert_equal "Prof. Reis", Projeto.find(projeto.id).orientador
    assert_turbo_stream action: "replace", target: "linha_projeto_#{projeto.id}"
    assert_turbo_stream action: "update", target: "painel"
  end

  test "salvar mantém busca e página nos links da linha e do painel" do
    projeto = projeto_chamado("Identifica foto")
    filtros = { q: "foto", page: "2" }
    patch projeto_path(projeto, filtros), as: :turbo_stream, params: { projeto: { orientador: "Prof. Reis" } }
    assert_turbo_stream action: "replace", target: "linha_projeto_#{projeto.id}" do
      assert_select "a[href='#{projeto_path(projeto, filtros)}']"
    end
    assert_turbo_stream action: "update", target: "painel" do
      assert_select "a[href='#{edit_projeto_path(projeto, filtros)}']"
    end
  end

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
    assert_select "a[href=?]", quadro_path(projeto.quadro, q: "foto", page: "2"), text: /Voltar ao quadro/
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

  test "abrir projeto e editar levam busca e página adiante" do
    projeto = projeto_chamado("Identifica foto")
    filtros = { q: "foto", page: "2" }
    get projeto_path(projeto, filtros), headers: FRAME
    assert_select "a[href=?]", projeto_path(projeto, filtros), text: "Abrir projeto"
    get projeto_path(projeto, filtros)
    assert_select "a[href=?]", edit_projeto_path(projeto, filtros), text: "Editar"
  end

  test "etapa nunca alterada não mostra data" do
    get projeto_path(projeto_chamado("S/N")), headers: FRAME
    assert_select "p", text: /atualizado em/, count: 0
  end

  test "marcar e retomar não finalizado atualiza contadores e volta ao calculado" do
    projeto = projeto_chamado("Biomedcells 2.0")
    patch projeto_path(projeto), as: :turbo_stream, params: { projeto: { nao_finalizado: "1" } }
    assert_equal "nao_finalizado", projeto.reload.status
    assert_turbo_stream action: "update", target: "contador_nao_finalizado"
    assert_turbo_stream action: "replace", target: "status_projeto_#{projeto.id}" do
      assert_select "button", "Retomar projeto"
    end
    assert_turbo_stream action: "update", target: "painel" do
      assert_select "button", "Retomar projeto"
    end

    patch projeto_path(projeto), as: :turbo_stream, params: { projeto: { nao_finalizado: "0" } }
    assert_equal "em_andamento", projeto.reload.status
  end

  test "status enviado direto é ignorado" do
    projeto = projeto_chamado("Sist. Gestor")
    patch projeto_path(projeto), as: :turbo_stream, params: { projeto: { status: "concluido" } }
    assert_equal "nao_finalizado", projeto.reload.status
  end

  test "não finalizado em projeto com outro campo inválido responde 422 e mantém o status" do
    projeto = projeto_chamado("Identifica foto")
    projeto.update_columns(finalidade: "outro", finalidade_outro: nil)
    patch projeto_path(projeto), headers: FRAME, params: { projeto: { nao_finalizado: "1" } }
    assert_response :unprocessable_content
    assert_equal "concluido", projeto.reload.status
    assert_select "##{dom_id(projeto, :status)} span", "Concluído"
    assert_select "##{dom_id(projeto, :status)} p", /não pode ficar em branco/
  end

  test "não permite trocar o projeto de quadro" do
    projeto = projeto_chamado("Identifica foto")
    patch projeto_path(projeto), as: :turbo_stream,
      params: { projeto: { nome: "Identifica foto", quadro_id: quadro_do_semestre("2026.1").id } }
    assert_equal quadro_do_semestre("2026.2").id, Projeto.find(projeto.id).quadro_id
  end

  test "sem turbo, salvar redireciona para o detalhe" do
    projeto = projeto_chamado("Identifica foto")
    patch projeto_path(projeto), params: { projeto: { finalidade: "tcc" } }
    assert_redirected_to projeto_path(projeto)
  end

  test "cria projeto com finalidade outro e o texto digitado" do
    post quadro_projetos_path(quadro_do_semestre("2026.2")), as: :turbo_stream,
      params: { projeto: { nome: "App Extensão", finalidade: "outro", finalidade_outro: "Extensão" } }
    assert_response :success
    novo = Projeto.find_by!(nome: "App Extensão")
    assert_equal [ "outro", "Extensão" ], [ novo.finalidade, novo.finalidade_outro ]
  end

  test "edita finalidade para outro com o texto digitado" do
    projeto = projeto_chamado("Identifica foto")
    patch projeto_path(projeto), as: :turbo_stream,
      params: { projeto: { finalidade: "outro", finalidade_outro: "Pesquisa" } }
    assert_response :success
    assert_equal "Pesquisa", Projeto.find(projeto.id).rotulo_finalidade
  end

  test "finalidade fora da lista devolve 422" do
    projeto = projeto_chamado("Identifica foto")
    patch projeto_path(projeto), headers: FRAME, params: { projeto: { finalidade: "Doutorado" } }
    assert_response :unprocessable_content
    assert_equal "uso_interno", Projeto.find(projeto.id).finalidade
  end

  test "detalhe mostra o rótulo da finalidade" do
    get projeto_path(projeto_chamado("Nosso Lar")), headers: FRAME
    assert_select "dd", "Projeto de extensão"
    get projeto_path(projeto_chamado("Identifica foto")), headers: FRAME
    assert_select "dd", "Uso interno"
  end

  test "painel aberto via frame mantém a página na URL de fechar" do
    get projeto_path(projeto_chamado("Identifica foto"), q: "foto", page: 2), headers: FRAME
    assert_select "[data-painel-url-fechar-value*='page=2']"
  end

  test "formulário tem finalidade como lista com opção em branco e campo para outra" do
    get new_quadro_projeto_path(quadro_do_semestre("2026.2")), headers: FRAME
    assert_select "select[name='projeto[finalidade]']" do
      assert_select "option", count: Projeto::FINALIDADES.size + 1
      assert_select "option[value='']", "Não informada"
      assert_select "option[value=pos_graduacao]", "Pós-graduação"
      assert_select "option[selected]", count: 0
    end
    assert_select "label[for=projeto_finalidade_outro]", "Qual finalidade?*"
    # Escondido até marcar "Outro" (CSS :has, sem depender de JS).
    assert_select "#finalidade_outro_campo.hidden input[name='projeto[finalidade_outro]'][data-finalidade-target=outro]"
    assert_select "[data-controller=finalidade] select[data-action~='finalidade#aoEscolher']"
  end

  test "editar projeto com outra finalidade já traz outro marcado e o texto digitado" do
    get edit_projeto_path(projeto_chamado("Nosso Lar")), headers: FRAME
    assert_select "select[name='projeto[finalidade]'] option[selected][value=outro]"
    assert_select "input[name='projeto[finalidade_outro]'][value='Projeto de extensão']"
    get edit_projeto_path(projeto_chamado("Identifica foto")), headers: FRAME
    assert_select "select[name='projeto[finalidade]'] option[selected][value=uso_interno]"
  end

  test "outro sem texto devolve 422 com o campo visível marcado como inválido" do
    patch projeto_path(projeto_chamado("Identifica foto")), headers: FRAME,
      params: { projeto: { nome: "Identifica foto", finalidade: "outro", finalidade_outro: "" } }
    assert_response :unprocessable_content
    assert_select "select[name='projeto[finalidade]'] option[selected][value=outro]"
    assert_select "input[name='projeto[finalidade_outro]'][aria-invalid=true][aria-describedby=finalidade_outro_ajuda]"
    assert_select "#finalidade_outro_ajuda", "não pode ficar em branco"
    assert_select "select[name='projeto[finalidade]'][aria-invalid=true]", count: 0
  end

  test "finalidade fora da lista marca a lista como inválida" do
    patch projeto_path(projeto_chamado("Identifica foto")), headers: FRAME,
      params: { projeto: { nome: "Identifica foto", finalidade: "Doutorado" } }
    assert_response :unprocessable_content
    assert_select "select[name='projeto[finalidade]'][aria-invalid=true][aria-describedby=finalidade_ajuda]"
    assert_select "#finalidade_ajuda", "não é válida"
  end

  test "finalidade em branco salva como não informada" do
    projeto = projeto_chamado("Identifica foto")
    patch projeto_path(projeto), as: :turbo_stream, params: { projeto: { finalidade: "", finalidade_outro: "" } }
    assert_response :success
    assert_nil Projeto.find(projeto.id).finalidade
  end

  test "editar e cancelar mantêm os filtros do quadro" do
    projeto = projeto_chamado("Identifica foto")
    get projeto_path(projeto, q: "foto", page: 2), headers: FRAME
    assert_select "a[href=?]", edit_projeto_path(projeto, q: "foto", page: 2), text: "Editar"
    get edit_projeto_path(projeto, q: "foto", page: 2), headers: FRAME
    assert_select "a[href=?]", projeto_path(projeto, q: "foto", page: 2), text: "Cancelar"
    assert_select "form[action=?]", projeto_path(projeto, q: "foto", page: 2)
  end
end
