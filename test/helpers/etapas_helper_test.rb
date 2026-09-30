require "test_helper"

class EtapasHelperTest < ActionView::TestCase
  test "estados usam as cores dos status equivalentes e amarelo da marca para revisão" do
    assert_equal ProjetosHelper::CLASSES_STATUS["nao_iniciado"], classes_estado("pendente")
    assert_equal ProjetosHelper::CLASSES_STATUS["em_andamento"], classes_estado("em_andamento")
    assert_equal ProjetosHelper::CLASSES_STATUS["concluido"], classes_estado("concluida")
    assert_equal "bg-accent-50 border-accent-200 text-accent-800", classes_estado("em_revisao")
    assert_equal classes_estado("pendente"), classes_estado("desconhecido")
  end

  test "pontos das etapas usam a cor de cada estado" do
    assert_equal "bg-zinc-300", classes_ponto("pendente")
    assert_equal "bg-secondary", classes_ponto("em_andamento")
    assert_equal "bg-accent", classes_ponto("em_revisao")
    assert_equal "bg-green-600", classes_ponto("concluida")
    assert_equal "bg-zinc-300", classes_ponto("desconhecido")
  end

  test "marcadores da linha do tempo têm texto com contraste AA sobre a cor do estado" do
    assert_equal "bg-zinc-200 text-zinc-700", classes_marcador("pendente")
    assert_equal "bg-secondary text-secondary-900", classes_marcador("em_andamento")
    assert_equal "bg-accent text-accent-900", classes_marcador("em_revisao")
    assert_equal "bg-green-600 text-white", classes_marcador("concluida")
  end
end
