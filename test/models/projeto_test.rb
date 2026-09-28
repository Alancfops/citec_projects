require "test_helper"

class ProjetoTest < ActiveSupport::TestCase
  setup { @quadro = quadro_do_semestre("2026.2") }

  test "nome é obrigatório" do
    projeto = Projeto.new(quadro_id: @quadro.id, nome: "  ")
    assert_not projeto.save
    assert_includes projeto.errors[:nome], "não pode ficar em branco"
  end

  test "novo projeto começa como não iniciado" do
    projeto = Projeto.new(quadro_id: @quadro.id, nome: "Novo")
    assert projeto.save
    assert_equal "nao_iniciado", Projeto.find(projeto.id).status
  end

  test "é um model Active Record que pertence a um quadro" do
    assert_operator Projeto, :<, ApplicationRecord
    assert_equal @quadro, projeto_chamado("Identifica foto").quadro
  end

  test "projeto sem quadro é inválido" do
    assert_not Projeto.new(nome: "Solto").valid?
  end

  test "find levanta RecordNotFound para id inexistente" do
    assert_raises(ActiveRecord::RecordNotFound) { Projeto.find(999) }
  end

  test "devs_responsaveis persiste como lista no banco" do
    projeto = @quadro.projetos.create!(nome: "Lista", devs_texto: "Ana, João")
    assert_equal %w[Ana João], Projeto.uncached { Projeto.find(projeto.id).devs_responsaveis }
  end

  test "banco exige nome e status válido mesmo sem passar pela validação" do
    assert_raises(ActiveRecord::NotNullViolation) { Projeto.insert!({ quadro_id: @quadro.id, nome: nil }) }
    assert_raises(ActiveRecord::StatementInvalid) { Projeto.insert!({ quadro_id: @quadro.id, nome: "X", status: "invalido" }) }
  end

  test "banco exige quadro existente" do
    assert_raises(ActiveRecord::InvalidForeignKey) { Projeto.insert!({ quadro_id: 999, nome: "Órfão" }) }
  end

  test "status inválido não salva e não altera o banco" do
    projeto = projeto_chamado("Identifica foto")
    assert_not projeto.update(status: "invalido")
    assert_equal "concluido", Projeto.find(projeto.id).status
  end

  test "devs_texto separa por vírgula e ignora vazios" do
    projeto = Projeto.new(devs_texto: " Ana , ,João,  ")
    assert_equal %w[Ana João], projeto.devs_responsaveis
    assert_equal "Ana, João", projeto.devs_texto
    assert_equal [], Projeto.new(devs_texto: "").devs_responsaveis
  end

  test "save transforma texto em branco em nil" do
    projeto = Projeto.new(quadro_id: @quadro.id, nome: " X ", orientador: "   ")
    projeto.save
    assert_equal "X", projeto.nome
    assert_nil projeto.orientador
  end

  test "update persiste alterações" do
    projeto = projeto_chamado("Sist. Gestor")
    assert projeto.update(status: "em_andamento", devs_texto: "Bia")
    salvo = Projeto.find(projeto.id)
    assert_equal "em_andamento", salvo.status
    assert_equal [ "Bia" ], salvo.devs_responsaveis
  end

  test "rotulo_status em português" do
    assert_equal "Não finalizado", Projeto.new(status: "nao_finalizado").rotulo_status
  end

  test "filtrar por status" do
    resultado = Projeto.filtrar(@quadro.projetos, status: "concluido")
    assert resultado.any?
    assert resultado.all?(&:concluido?)
  end

  test "status desconhecido no filtro é ignorado" do
    assert_equal @quadro.projetos.size, Projeto.filtrar(@quadro.projetos, status: "xyz").size
  end

  test "busca ignora caixa e acento em nome, professor e devs" do
    assert_includes Projeto.filtrar(@quadro.projetos, q: "inclusao").map(&:nome).join, "Inclusão digital"
    assert_includes Projeto.filtrar(@quadro.projetos, q: "WAGNER").map(&:professor_cliente), "Wagner"
    assert_includes Projeto.filtrar(@quadro.projetos, q: "bia").map(&:nome), "Identifica foto"
  end

  test "busca por % e _ é literal" do
    assert_empty Projeto.filtrar(@quadro.projetos, q: "%")
    assert_empty Projeto.filtrar(@quadro.projetos, q: "_")
  end

  test "ordena por nome ascendente por padrão, inclusive com coluna inválida" do
    nomes = Projeto.filtrar(@quadro.projetos, sort: ";drop", dir: "xyz").map(&:nome)
    assert_equal nomes.sort_by { |n| Projeto.normalizar(n) }, nomes
  end

  test "ordena por status desc e deixa vazios no fim ao ordenar por devs" do
    status = Projeto.filtrar(@quadro.projetos, sort: "status", dir: "desc").map(&:status)
    assert_equal status.sort_by { |s| -Projeto::STATUS.index(s) }, status

    devs = Projeto.filtrar(@quadro.projetos, sort: "devs", dir: "desc").map(&:devs_texto)
    primeiro_vazio = devs.index("")
    assert devs[primeiro_vazio..].all?(&:empty?), "vazios devem ficar no fim"
  end
end
