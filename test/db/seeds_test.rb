require "test_helper"

class SeedsTest < ActiveSupport::TestCase
  def carregar_seeds = load Rails.root.join("db/seeds.rb")

  test "seeds criam os quadros e projetos de exemplo e podem rodar de novo sem duplicar" do
    apagar_tudo!
    2.times { carregar_seeds }

    assert_equal %w[2026.2 2026.1], Quadro.recentes_primeiro.map(&:semestre)
    assert_equal 16, Projeto.count
    inclusao = Projeto.where("nome LIKE ?", "Inclusão digital%").sole
    assert_equal [ "João Lima", "Rafa Torres" ], inclusao.devs_responsaveis
    assert_equal "em_andamento", inclusao.status
  end

  test "seeds não mexem no banco em produção" do
    apagar_tudo!
    ambiente = Rails.env
    begin
      Rails.env = "production"
      carregar_seeds
    ensure
      Rails.env = ambiente
    end

    assert_equal 0, Quadro.count
  end
end
