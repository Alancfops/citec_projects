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

  test "link direto renderiza o quadro do projeto com o painel aberto" do
    projeto = projeto_chamado("AgilPlack")
    get projeto_path(projeto)
    assert_response :success
    assert_select "summary", /2026\.1/
    assert_select "turbo-frame#tabela"
    assert_select "turbo-frame#painel h2", "AgilPlack"
  end

  test "painel aberto via frame mantém filtros na URL de fechar" do
    projeto = projeto_chamado("Identifica foto")
    get projeto_path(projeto, q: "sist"), headers: FRAME
    assert_response :success
    assert_select "[data-painel-url-fechar-value*='q=sist']"
  end

  test "acesso direto ao projeto com filtro mostra o quadro filtrado atrás do painel" do
    get projeto_path(projeto_chamado("Identifica foto"), status: "concluido")
    assert_response :success
    assert_select "#projetos-linhas a", text: /Sist\. Gestor/, count: 0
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

  test "troca de status atualiza contadores" do
    projeto = projeto_chamado("Sist. Gestor")
    patch projeto_path(projeto), as: :turbo_stream, params: { projeto: { status: "em_andamento" } }
    assert_equal "em_andamento", Projeto.find(projeto.id).status
    assert_turbo_stream action: "update", target: "contador_em_andamento"
    assert_turbo_stream action: "update", target: "contador_nao_finalizado"
  end

  test "status inválido responde 422 sem alterar" do
    projeto = projeto_chamado("Sist. Gestor")
    patch projeto_path(projeto), params: { projeto: { status: "invalido" } }
    assert_response :unprocessable_content
    assert_equal "nao_finalizado", Projeto.find(projeto.id).status
  end

  test "status inválido no painel mostra o erro junto ao seletor" do
    projeto = projeto_chamado("Sist. Gestor")
    patch projeto_path(projeto), headers: FRAME, params: { projeto: { status: "invalido" } }
    assert_response :unprocessable_content
    assert_select "turbo-frame#painel", /não é válido/
    assert_select "turbo-frame#painel select[name='projeto[status]']"
  end

  test "não permite trocar o projeto de quadro" do
    projeto = projeto_chamado("Identifica foto")
    patch projeto_path(projeto), as: :turbo_stream,
      params: { projeto: { nome: "Identifica foto", quadro_id: quadro_do_semestre("2026.1").id } }
    assert_equal quadro_do_semestre("2026.2").id, Projeto.find(projeto.id).quadro_id
  end

  test "sem turbo, salvar redireciona para o detalhe" do
    projeto = projeto_chamado("Identifica foto")
    patch projeto_path(projeto), params: { projeto: { finalidade: "TCC" } }
    assert_redirected_to projeto_path(projeto)
  end

  test "detalhe tem seletor de status que envia sozinho" do
    get projeto_path(projeto_chamado("Identifica foto")), headers: FRAME
    assert_select "form[data-controller=envio-automatico] select[name='projeto[status]'] option[selected][value=concluido]"
  end
end
