require "test_helper"

class QuadrosControllerTest < ActionDispatch::IntegrationTest
  # 12 projetos das fixtures + 45 = 57 no quadro 2026.2: página 1 com 50, página 2 com 7 ("Zz 39".."Zz 45").
  def encher_quadro!
    quadro = quadro_do_semestre("2026.2")
    Projeto.insert_all!((1..45).map { |n| { quadro_id: quadro.id, nome: format("Zz %02d", n) } })
    quadro
  end

  def linhas = css_select("#projetos-linhas a")
  def pagy = controller.instance_variable_get(:@pagy)

  test "raiz mostra o quadro vigente" do
    get root_path
    assert_response :success
    assert_select "summary", /2026\.2/
    assert_select "#projetos-linhas a", text: /Identifica foto/
    assert_select "#projetos-linhas a", text: /AgilPlack/, count: 0
  end

  test "raiz cria o quadro do semestre atual quando não existe nenhum" do
    apagar_tudo!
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

  test "contadores contam o quadro inteiro, não só o resultado filtrado" do
    get root_path, params: { status: "concluido", q: "foto" }
    assert_select "#contador_todos", quadro_do_semestre("2026.2").projetos.count.to_s
    assert_select "#contador_em_andamento", "4"
  end

  test "quadro pagina a tabela com 50 projetos por página" do
    encher_quadro!
    get root_path
    assert_equal 50, linhas.size
    assert_equal [ 1, 2, 57 ], [ pagy.page, pagy.last, pagy.count ]

    get root_path, params: { page: 2 }
    assert_equal 7, linhas.size
    assert_select "#projetos-linhas a", text: /Zz 45/
  end

  test "página além da última mostra a última" do
    encher_quadro!
    get root_path, params: { page: 99 }
    assert_response :success
    assert_equal 2, pagy.page
    assert_equal 7, linhas.size
  end

  test "página inválida mostra a primeira" do
    get root_path, params: { page: "abc" }
    assert_response :success
    assert_equal 1, pagy.page
    assert_select "#projetos-linhas a", text: /Identifica foto/
  end

  test "quadro sem projetos pagina sem erro" do
    apagar_tudo!
    travel_to(Date.new(2026, 9, 24)) { get root_path, params: { page: 3 } }
    assert_response :success
    assert_equal 1, pagy.page
  end

  test "contadores continuam do quadro inteiro com paginação" do
    encher_quadro!
    get root_path, params: { page: 2 }
    assert_select "#contador_todos", "57"
  end

  test "links da página seguinte mantêm busca, filtro e ordenação e apontam para o quadro" do
    quadro = encher_quadro!
    get root_path, params: { q: "zz", sort: "nome", dir: "desc", status: "nao_iniciado" }
    url = pagy.page_url(2)
    assert url.start_with?(quadro_path(quadro) + "?"), url
    assert_equal({ "q" => "zz", "sort" => "nome", "dir" => "desc", "status" => "nao_iniciado", "page" => "2" },
      Rack::Utils.parse_query(URI(url).query))
  end

  test "link da linha mantém a página atual" do
    encher_quadro!
    get root_path, params: { page: 2 }
    assert_select "#projetos-linhas a[href*='page=2']", count: 7
  end

  test "tabela com uma página só não mostra a paginação" do
    get root_path
    assert_select "nav[aria-label='Paginação']", count: 0
  end

  test "paginação mostra o intervalo e leva à página seguinte dentro do frame da tabela" do
    quadro = encher_quadro!
    get root_path, params: { q: "", status: "" }
    assert_select "turbo-frame#tabela[data-turbo-action=advance][data-controller=paginacao] nav[aria-label='Paginação']" do
      assert_select "p", /Mostrando\s+1–50\s+de\s+57/
      assert_select "span[aria-disabled=true]", "Anterior"
      assert_select "[aria-current=page]", /1/
      assert_select "a[rel=next][href^='#{quadro_path(quadro)}'][href*='page=2']", "Próxima"
      assert_select "a[data-action='paginacao#trocar']", minimum: 2
    end

    get root_path, params: { page: 2 }
    assert_select "nav[aria-label='Paginação']" do
      assert_select "p", /Mostrando\s+51–57\s+de\s+57/
      assert_select "a[rel=prev]", "Anterior"
      assert_select "span[aria-disabled=true]", "Próxima"
    end
  end

  test "quadro tem link para a busca em todos os semestres" do
    get root_path
    assert_select "a[href='#{projetos_path}'][data-turbo-frame=_top]", /Buscar em todos os semestres/
  end
end
