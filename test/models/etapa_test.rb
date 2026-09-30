require "test_helper"

class EtapaTest < ActiveSupport::TestCase
  def projeto = projeto_chamado("Identifica foto")

  test "nome e estado precisam estar nas listas" do
    etapa = Etapa.new(projeto: projeto, nome: "outra", estado: "talvez")
    assert_not etapa.valid?
    assert_includes etapa.errors[:nome], "não é válida"
    assert_includes etapa.errors[:estado], "não é válido"
  end

  test "no máximo uma etapa de cada tipo por projeto" do
    repetida = Etapa.new(projeto: projeto, nome: "design", estado: "pendente")
    assert_not repetida.valid?
    assert_raises(ActiveRecord::RecordNotUnique) { Etapa.insert!({ projeto_id: projeto.id, nome: "design" }) }
  end

  test "banco aceita exatamente os nomes e estados das constantes" do
    novo = quadro_do_semestre("2026.2").projetos.create!(nome: "Constraints")
    Etapa.where(projeto: novo).delete_all
    Etapa::NOMES.zip(Etapa::ESTADOS.cycle).each do |nome, estado|
      assert Etapa.insert!({ projeto_id: novo.id, nome: nome, estado: estado })
    end
    assert_raises(ActiveRecord::StatementInvalid) { Etapa.insert!({ projeto_id: novo.id, nome: "outra" }) }
  end

  test "banco recusa estado fora da lista" do
    etapa = projeto.etapas.first
    assert_raises(ActiveRecord::StatementInvalid) { etapa.update_column(:estado, "talvez") }
  end

  test "estados_iniciais segue o status do projeto" do
    assert_equal Etapa::NOMES.index_with("pendente"), Etapa.estados_iniciais("nao_iniciado")
    assert_equal Etapa::NOMES.index_with("pendente"), Etapa.estados_iniciais("nao_finalizado")
    assert_equal Etapa::NOMES.index_with("concluida"), Etapa.estados_iniciais("concluido")
    assert_equal Etapa::NOMES.index_with("pendente").merge("requisitos" => "em_andamento"),
                 Etapa.estados_iniciais("em_andamento")
  end

  test "rótulos em português" do
    etapa = Etapa.new(nome: "validacao", estado: "em_revisao")
    assert_equal [ "Validação", "Em revisão" ], [ etapa.rotulo_nome, etapa.rotulo_estado ]
    assert_equal [ "Pendente", "pendente" ], Etapa.opcoes_estado.first
  end
end
