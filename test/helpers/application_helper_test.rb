require "test_helper"

class ApplicationHelperTest < ActionView::TestCase
  test "valor_ou_traco devolve o valor ou um traço cinza" do
    assert_equal "Tacy", valor_ou_traco("Tacy")
    assert_includes valor_ou_traco(nil), "—"
    assert_includes valor_ou_traco(""), "text-gray-400"
  end

  test "paginas_visiveis mostra primeira, última e vizinhas da atual com saltos" do
    pagina = ->(page, last) { Struct.new(:page, :last).new(page, last) }
    assert_equal [ 1 ], paginas_visiveis(pagina.(1, 1))
    assert_equal [ 1, 2, 3 ], paginas_visiveis(pagina.(2, 3))
    assert_equal [ 1, 2, :gap, 9 ], paginas_visiveis(pagina.(1, 9))
    assert_equal [ 1, :gap, 4, 5, 6, :gap, 9 ], paginas_visiveis(pagina.(5, 9))
    assert_equal [ 1, 2, 3, 4, :gap, 9 ], paginas_visiveis(pagina.(3, 9))
    assert_equal [ 1, :gap, 8, 9 ], paginas_visiveis(pagina.(9, 9))
  end
end
