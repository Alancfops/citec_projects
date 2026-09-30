require "test_helper"

class QuadrosHelperTest < ActionView::TestCase
  test "link de ordenação mantém busca e filtro mas volta para a primeira página" do
    quadro = quadro_do_semestre("2026.2")
    html = link_ordenacao("Nome", "nome", quadro: quadro, filtros: { q: "foto", status: "concluido", page: "3" })
    href = Nokogiri::HTML.fragment(html).at("a")["href"]
    assert_equal({ "q" => "foto", "status" => "concluido", "sort" => "nome", "dir" => "desc" }, Rack::Utils.parse_query(URI(href).query))
  end
end
