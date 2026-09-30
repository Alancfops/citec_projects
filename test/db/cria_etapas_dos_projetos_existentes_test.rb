require "test_helper"
require Rails.root.join("db/migrate/20260930120100_cria_etapas_dos_projetos_existentes")

# Roda o up/down da migração de dados sobre as fixtures, depois de apagar as etapas delas.
class CriaEtapasDosProjetosExistentesTest < ActiveSupport::TestCase
  def migracao = CriaEtapasDosProjetosExistentes.new.tap { |m| m.verbose = false }
  def estados(nome) = Etapa.where(projeto: projeto_chamado(nome)).pluck(:nome, :estado).to_h

  setup { Etapa.delete_all }

  test "cria as 5 etapas de cada projeto, coerentes com o status" do
    migracao.up
    assert_equal Projeto.count * 5, Etapa.count
    assert_equal Etapa::NOMES.index_with("concluida"), estados("Identifica foto")
    assert_equal Etapa::NOMES.index_with("pendente"), estados("Sist. Gestor")
    assert_equal Etapa::NOMES.index_with("pendente"), estados("S/N")
    assert_equal Etapa::NOMES.index_with("pendente").merge("requisitos" => "em_andamento"), estados("Biomedcells 2.0")
  end

  test "status dos projetos continua igual ao calculado (fora Não finalizado)" do
    migracao.up
    Projeto.where.not(status: "nao_finalizado").find_each do |projeto|
      assert_equal projeto.status, projeto.status_pelas_etapas, projeto.nome
    end
  end

  test "pode rodar de novo sem duplicar e o down apaga tudo" do
    migracao.up
    migracao.up
    assert_equal Projeto.count * 5, Etapa.count
    migracao.down
    assert_equal 0, Etapa.count
  end
end
