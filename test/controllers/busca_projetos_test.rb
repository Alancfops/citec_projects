require "test_helper"

# Busca de projetos em todos os semestres: GET /projetos (projetos#index).
class BuscaProjetosTest < ActionDispatch::IntegrationTest
  def pagy = controller.instance_variable_get(:@pagy)
  def projetos = controller.instance_variable_get(:@projetos)

  test "sem termo não lista nada e pede a busca" do
    get projetos_path
    assert_response :success
    assert_empty projetos
    assert_select "#resultados li", count: 0
    assert_select "form[action='#{projetos_path}'][method=get] input[name=q]"

    get projetos_path, params: { q: "   ", status: "concluido" }
    assert_empty projetos
  end

  test "encontra projetos de semestres diferentes e mostra o semestre de cada um" do
    get projetos_path, params: { q: "a" }
    assert_response :success
    semestres = projetos.map { |projeto| projeto.quadro.semestre }
    assert_includes semestres, "2026.1"
    assert_includes semestres, "2026.2"
    assert_equal semestres.sort.reverse, semestres
    assert_select "#resultados li", text: /AgilPlack.*2026\.1/m
  end

  test "busca ignora acento e caixa e aceita filtro de status" do
    get projetos_path, params: { q: "INCLUSAO", status: "em_andamento" }
    assert_equal 1, projetos.size
    get projetos_path, params: { q: "inclusão", status: "concluido" }
    assert_empty projetos
  end

  test "resultado é paginado e página além da última mostra a última" do
    quadro = quadro_do_semestre("2026.1")
    Projeto.insert_all!((1..55).map { |n| { quadro_id: quadro.id, nome: format("Lote %02d", n) } })

    get projetos_path, params: { q: "lote" }
    assert_equal 50, projetos.size
    assert_equal({ "q" => "lote", "page" => "2" }, Rack::Utils.parse_query(URI(pagy.page_url(2)).query))
    assert URI(pagy.page_url(2)).path == projetos_path

    get projetos_path, params: { q: "lote", page: 9 }
    assert_equal [ 2, 5 ], [ pagy.page, projetos.size ]
  end

  test "número de consultas não cresce com o número de resultados" do
    consultas = ->(termo) do
      contador = 0
      contar = ->(*, payload) { contador += 1 unless payload[:name].in?(%w[SCHEMA TRANSACTION]) }
      ActiveSupport::Notifications.subscribed(contar, "sql.active_record") { get projetos_path, params: { q: termo } }
      contador
    end
    assert_equal consultas.call("agilplack"), consultas.call("a")
  end

  test "sem termo mostra o convite para buscar" do
    get projetos_path
    assert_select "h1", "Buscar em todos os semestres"
    assert_select "#busca-vazia", /Digite um termo para buscar em todos os semestres/
    assert_select "input[name=q][autofocus]"
    assert_select "a[href='#{root_path}']", "Voltar ao quadro"
  end

  test "sem resultado mostra estado vazio e oferece tirar o filtro de status" do
    get projetos_path, params: { q: "inclusão", status: "concluido" }
    assert_select "#sem-resultados", /Nenhum projeto encontrado para “inclusão”/
    assert_select "#sem-resultados a[href=?]", projetos_path(q: "inclusão"), text: "Buscar em todos os status"
    assert_select "#resultados", count: 0
  end

  test "resultado mostra semestre e status e abre o projeto no quadro sem levar a busca" do
    get projetos_path, params: { q: "agilplack", status: "concluido", page: 1 }
    projeto = projeto_chamado("AgilPlack")
    assert_select "turbo-frame#resultados-busca[data-turbo-action=advance] #resultados li", count: 1 do
      assert_select "a[href='#{projeto_path(projeto)}'][data-turbo-frame=_top]"
      assert_select "span", "2026.1"
      assert_select "span.bg-green-50", "Concluído"
      assert_select "a", /Dev:\s*Lucas Pereira/
    end
    assert_select "form[data-turbo-frame=resultados-busca] input[type=radio][name=status][value=concluido][checked]"
    assert_select "nav[aria-label='Paginação']", count: 0
  end

  test "busca com várias páginas mostra a paginação com a busca nos links" do
    quadro = quadro_do_semestre("2026.1")
    Projeto.insert_all!((1..55).map { |n| { quadro_id: quadro.id, nome: format("Lote %02d", n) } })
    get projetos_path, params: { q: "lote" }
    assert_select "nav[aria-label='Paginação']" do
      assert_select "p", /Mostrando\s+1–50\s+de\s+55/
      assert_select "a[rel=next][href^='#{projetos_path}'][href*='q=lote'][href*='page=2']"
    end
  end
end
