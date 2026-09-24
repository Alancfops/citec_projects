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
    DadosMock.limpar!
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

  test "find levanta RegistroNaoEncontrado para id inexistente" do
    assert_raises(RegistroNaoEncontrado) { Quadro.find(999) }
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

  test "create concorrente do mesmo semestre persiste só um" do
    threads = Array.new(10) { Thread.new { Quadro.create(semestre: "2027.1") } }
    threads.each(&:join)

    assert_equal 1, Quadro.all.count { |quadro| quadro.semestre == "2027.1" }
  end
end
