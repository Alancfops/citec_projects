require "test_helper"

class EtapasHelperTest < ActionView::TestCase
  test "estados usam as cores dos status equivalentes e amarelo da marca para revisão" do
    assert_equal ProjetosHelper::CLASSES_STATUS["nao_iniciado"], classes_estado("pendente")
    assert_equal ProjetosHelper::CLASSES_STATUS["em_andamento"], classes_estado("em_andamento")
    assert_equal ProjetosHelper::CLASSES_STATUS["concluido"], classes_estado("concluida")
    assert_equal "bg-accent-50 border-accent-200 text-accent-800", classes_estado("em_revisao")
    assert_equal classes_estado("pendente"), classes_estado("desconhecido")
  end
end
