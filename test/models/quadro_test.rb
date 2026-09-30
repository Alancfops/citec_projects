require "test_helper"

class QuadroTest < ActiveSupport::TestCase
  test "aceita semestre AAAA.1 e AAAA.2" do
    assert Quadro.new(semestre: "2027.1").valid?
    assert Quadro.new(semestre: "2027.2").valid?
  end

  test "rejeita formatos inválidos" do
    [ "2027", "2027.3", "27.1", "2027-1", "", nil ].each do |semestre|
      assert_not Quadro.new(semestre: semestre).valid?, "deveria rejeitar #{semestre.inspect}"
    end
  end

  test "semestre é único" do
    quadro = Quadro.new(semestre: "2026.2")
    assert_not quadro.valid?
    assert_includes quadro.errors[:semestre], "já existe"
  end

  test "recentes_primeiro ordena do mais novo para o mais antigo" do
    assert_equal %w[2026.2 2026.1], Quadro.recentes_primeiro.map(&:semestre)
  end

  test "vigente é o quadro mais recente" do
    assert_equal "2026.2", Quadro.vigente.semestre
    assert Quadro.vigente.vigente?
    assert_not quadro_do_semestre("2026.1").vigente?
  end

  test "vigente! cria o quadro do semestre da data atual quando não há nenhum" do
    apagar_tudo!
    travel_to Date.new(2026, 9, 24) do
      quadro = Quadro.vigente!
      assert quadro.persisted?
      assert_equal "2026.2", quadro.semestre
    end
  end

  test "semestre_para usa .1 para jan-jun e .2 para jul-dez" do
    assert_equal "2026.1", Quadro.semestre_para(Date.new(2026, 6, 30))
    assert_equal "2026.2", Quadro.semestre_para(Date.new(2026, 7, 1))
  end

  test "proximo_semestre vira o ano no .2" do
    assert_equal "2026.2", Quadro.new(semestre: "2026.1").proximo_semestre
    assert_equal "2027.1", Quadro.new(semestre: "2026.2").proximo_semestre
  end

  test "proximo_semestre_sugerido segue o vigente" do
    assert_equal "2027.1", Quadro.proximo_semestre_sugerido
  end

  test "create persiste e atribui id" do
    quadro = Quadro.create(semestre: "2027.1")
    assert quadro.persisted?
    assert_equal quadro, Quadro.find(quadro.id)
  end

  test "é um model Active Record persistido no Postgres" do
    assert_operator Quadro, :<, ApplicationRecord
    quadro = Quadro.create(semestre: "2027.1")
    assert_equal "2027.1", Quadro.uncached { Quadro.find(quadro.id).semestre }
  end

  test "find levanta RecordNotFound para id inexistente" do
    assert_raises(ActiveRecord::RecordNotFound) { Quadro.find(999) }
  end

  test "projetos traz só os projetos do quadro" do
    nomes = quadro_do_semestre("2026.1").projetos.map(&:nome)
    assert_includes nomes, "AgilPlack"
    assert_not_includes nomes, "Identifica foto"
  end

  test "contagens_por_status inclui todos os status, mesmo zerados" do
    contagens = quadro_do_semestre("2026.2").contagens_por_status
    assert_equal Projeto::STATUS, contagens.keys
    assert_equal quadro_do_semestre("2026.2").projetos.size, contagens.values.sum
  end

  test "banco garante semestre único mesmo sem passar pela validação" do
    assert_raises(ActiveRecord::RecordNotUnique) do
      Quadro.insert!({ semestre: "2026.2" })
    end
  end

  test "corrida no semestre único (validação passa, índice recusa) vira erro de validação" do
    quadro = Quadro.new(semestre: "2026.2")
    assert_not quadro.save(validate: false)
    assert_includes quadro.errors[:semestre], "já existe"
    assert_equal 1, Quadro.where(semestre: "2026.2").count
  end

  test "banco recusa semestre fora do formato" do
    assert_raises(ActiveRecord::StatementInvalid) { Quadro.insert!({ semestre: "2026.3" }) }
  end

  test "vigente! devolve o existente quando o semestre atual já foi criado" do
    travel_to Date.new(2026, 9, 24) do
      assert_equal quadro_do_semestre("2026.2"), Quadro.vigente!
    end
    assert_equal 2, Quadro.count
  end

  test "quadro com projetos não pode ser apagado (histórico permanente)" do
    assert_raises(ActiveRecord::InvalidForeignKey) { Quadro.where(semestre: "2026.1").delete_all }
  end

  test "contagens_por_status faz uma única contagem agrupada no banco" do
    quadro = quadro_do_semestre("2026.2")
    contagens = nil
    assert_queries_count(1) do
      assert_queries_match(/COUNT\(\*\).*GROUP BY/i, count: 1) { contagens = quadro.contagens_por_status }
    end
    assert_equal({ "nao_iniciado" => 5, "em_andamento" => 4, "concluido" => 2, "nao_finalizado" => 1 }, contagens)
  end
end
