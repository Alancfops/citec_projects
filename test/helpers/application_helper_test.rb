require "test_helper"

class ApplicationHelperTest < ActionView::TestCase
  test "valor_ou_traco devolve o valor ou um traço cinza" do
    assert_equal "Tacy", valor_ou_traco("Tacy")
    assert_includes valor_ou_traco(nil), "—"
    assert_includes valor_ou_traco(""), "text-gray-400"
  end
end
