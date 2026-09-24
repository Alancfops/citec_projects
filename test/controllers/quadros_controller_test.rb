require "test_helper"

class QuadrosControllerTest < ActionDispatch::IntegrationTest
  test "raiz mostra o quadro vigente" do
    get root_path
    assert_response :success
    assert_select "summary", /2026\.2/
    assert_select "#projetos-linhas a", text: /Identifica foto/
    assert_select "#projetos-linhas a", text: /AgilPlack/, count: 0
  end

  test "raiz cria o quadro do semestre atual quando não existe nenhum" do
    DadosMock.limpar!
    travel_to Date.new(2026, 9, 24) do
      get root_path
    end
    assert_response :success
    assert_select "summary", /2026\.2/
    assert_select "#vazio", /Nenhum projeto neste semestre/
  end

  test "quadro antigo mostra aviso com link para o vigente" do
    get quadro_path(quadro_do_semestre("2026.1"))
    assert_response :success
    assert_select "p", /não é o vigente/
    assert_select "#projetos-linhas a", text: /AgilPlack/
  end

  test "quadro inexistente responde 404" do
    get quadro_path(id: 999)
    assert_response :not_found
  end

  test "filtra por status e marca o filtro ativo" do
    get root_path, params: { status: "concluido" }
    assert_select "#projetos-linhas a", text: /Identifica foto/
    assert_select "#projetos-linhas a", text: /Sist\. Gestor/, count: 0
    assert_select "input[type=radio][name=status][value=concluido][checked]"
  end

  test "busca por texto sem acento" do
    get root_path, params: { q: "inclusao" }
    assert_select "#projetos-linhas a", count: 1
    assert_select "#projetos-linhas a", text: /Inclusão digital/
  end

  test "busca sem resultado mostra estado vazio com limpar filtros" do
    get root_path, params: { q: "%" }
    assert_select "#vazio", /Nenhum projeto encontrado/
    assert_select "#vazio a", text: "Limpar filtros"
  end

  test "ordena por nome desc" do
    get root_path, params: { sort: "nome", dir: "desc" }
    corpo = response.body
    assert corpo.index("Software p/ avaliação") < corpo.index("Badges p/ alunos"), "Software deveria vir antes de Badges"
  end

  test "sort e dir arbitrários não quebram" do
    get root_path, params: { sort: "; drop table", dir: "xyz" }
    assert_response :success
  end

  test "contadores por status" do
    get root_path
    quadro = quadro_do_semestre("2026.2")
    assert_select "#contador_todos", quadro.projetos.size.to_s
    assert_select "#contador_em_andamento", quadro.contagens_por_status["em_andamento"].to_s
  end

  test "linha abre o painel via turbo frame" do
    get root_path
    projeto = projeto_chamado("Identifica foto")
    assert_select "a#linha_projeto_#{projeto.id}[href='#{projeto_path(projeto)}'][data-turbo-frame=painel]"
  end

  test "link da linha mantém busca, filtro e ordenação" do
    get root_path, params: { q: "Identifica" }
    projeto = projeto_chamado("Identifica foto")
    assert_select "a#linha_projeto_#{projeto.id}[href*='q=Identifica']"
  end

  test "dev vazio aparece como traço" do
    get root_path, params: { q: "Badges" }
    assert_select "#projetos-linhas a span", text: "—"
  end

  test "novo semestre cria o próximo quadro, que vira o vigente" do
    post quadros_path, params: { semestre: "2027.1" }
    assert_redirected_to root_path
    follow_redirect!
    assert_select "summary", /2027\.1/
    assert_select "#vazio", /Nenhum projeto neste semestre/
    assert quadro_do_semestre("2026.2").projetos.any?, "histórico preservado"
    assert_select "[role=status]", /Quadro 2027\.1 criado/
  end

  test "duplo clique não cria semestre a mais" do
    post quadros_path, params: { semestre: "2027.1" }
    post quadros_path, params: { semestre: "2027.1" }
    assert_redirected_to root_path
    assert_equal "O próximo semestre é 2027.2. Atualize a página e tente de novo.", flash[:alert]
    assert_equal %w[2027.1 2026.2 2026.1], Quadro.recentes_primeiro.map(&:semestre)
    follow_redirect!
    assert_select "[role=alert]", /O próximo semestre é 2027\.2/
  end

  test "semestre fora de sequência é recusado" do
    post quadros_path, params: { semestre: "2030.1" }
    assert_equal %w[2026.2 2026.1], Quadro.recentes_primeiro.map(&:semestre)
  end
end
