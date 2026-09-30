require "test_helper"
require Rails.root.join("db/migrate/20260928130200_converte_finalidade_para_lista")

# A migração de dados roda uma vez só; aqui fica garantido o mapeamento de texto livre -> chave.
class ConverteFinalidadeParaListaTest < ActiveSupport::TestCase
  def mapear(texto) = ConverteFinalidadeParaLista.mapear(texto)

  test "reconhece as opções ignorando caixa, acento, espaços e hífen" do
    assert_equal [ "tcc", nil ], mapear(" TCC ")
    assert_equal [ "mestrado", nil ], mapear("mestrado")
    assert_equal [ "pos_graduacao", nil ], mapear("Pós-graduação")
    assert_equal [ "pos_graduacao", nil ], mapear("pos graduacao")
    assert_equal [ "pos_graduacao", nil ], mapear("Pós")
    assert_equal [ "uso_interno", nil ], mapear("Uso Interno")
  end

  test "texto não reconhecido vira outro com o texto original" do
    assert_equal [ "outro", "Extensão universitária" ], mapear(" Extensão universitária ")
  end

  test "vazio continua nulo" do
    assert_equal [ nil, nil ], mapear(nil)
    assert_equal [ nil, nil ], mapear("  ")
  end

  test "rotulo_de desfaz a conversão na volta" do
    assert_equal "Pós-graduação", ConverteFinalidadeParaLista.rotulo_de("pos_graduacao", nil)
    assert_equal "Extensão", ConverteFinalidadeParaLista.rotulo_de("outro", "Extensão")
    assert_nil ConverteFinalidadeParaLista.rotulo_de(nil, nil)
  end
end
