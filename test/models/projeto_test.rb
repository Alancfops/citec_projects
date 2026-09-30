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

  def filtrar(**filtros) = @quadro.projetos.filtrar(**filtros)

  test "filtrar devolve uma relation do Active Record, feita no banco" do
    assert_kind_of ActiveRecord::Relation, filtrar(q: "foto", status: "concluido", sort: "devs", dir: "desc")
  end

  test "filtrar por status" do
    resultado = filtrar(status: "concluido")
    assert resultado.any?
    assert resultado.all?(&:concluido?)
  end

  test "status desconhecido no filtro é ignorado" do
    assert_equal @quadro.projetos.count, filtrar(status: "xyz").count
  end

  test "busca ignora caixa e acento em nome, professor e devs" do
    assert_includes filtrar(q: "inclusao").map(&:nome).join, "Inclusão digital"
    assert_includes filtrar(q: "INCLUSÃO").map(&:nome).join, "Inclusão digital"
    assert_includes filtrar(q: "WAGNER").map(&:professor_cliente), "Wagner"
    assert_includes filtrar(q: "bia").map(&:nome), "Identifica foto"
    assert_includes filtrar(q: "joao lima").map(&:nome).join, "Inclusão digital"
  end

  test "busca fica restrita ao escopo recebido" do
    assert_empty filtrar(q: "AgilPlack")
    assert_equal [ "AgilPlack" ], Projeto.filtrar(q: "agilplack").map(&:nome)
  end

  test "busca por % e _ é literal" do
    assert_empty filtrar(q: "%")
    assert_empty filtrar(q: "_")
  end

  test "busca combina com filtro de status" do
    assert_equal [ "Identifica foto" ], filtrar(q: "foto", status: "concluido").map(&:nome)
    assert_empty filtrar(q: "foto", status: "em_andamento")
  end

  test "ordena por nome ascendente por padrão, inclusive com coluna inválida" do
    nomes = filtrar(sort: ";drop", dir: "xyz").map(&:nome)
    assert_equal nomes.sort_by { |n| normalizar(n) }, nomes
  end

  test "ordena por nome descendente ignorando acento e caixa" do
    nomes = filtrar(sort: "nome", dir: "desc").map(&:nome)
    assert_equal nomes.sort_by { |n| normalizar(n) }.reverse, nomes
  end

  test "ordena por status desc e deixa vazios no fim ao ordenar por devs" do
    status = filtrar(sort: "status", dir: "desc").map(&:status)
    assert_equal status.sort_by { |s| -Projeto::STATUS.index(s) }, status

    devs = filtrar(sort: "devs", dir: "desc").map(&:devs_texto)
    primeiro_vazio = devs.index("")
    assert devs[primeiro_vazio..].all?(&:empty?), "vazios devem ficar no fim"
    com_valor = devs[...primeiro_vazio]
    assert_equal com_valor.sort_by { |d| normalizar(d) }.reverse, com_valor
  end

  test "professor vazio fica no fim também em ordem ascendente" do
    sem_professor = @quadro.projetos.create!(nome: "AAA sem professor")
    projetos = filtrar(sort: "professor", dir: "asc")
    assert_equal sem_professor, projetos.to_a.last
    professores = projetos.map(&:professor_cliente).compact
    assert_equal professores.sort_by { |p| normalizar(p) }, professores
  end

  test "empate na ordenação desempata por id" do
    iguais = %w[Zeta Zeta Zeta].map { |nome| @quadro.projetos.create!(nome: nome) }
    assert_equal iguais.map(&:id), filtrar(sort: "nome").select { |p| p.nome == "Zeta" }.map(&:id)
    assert_equal iguais.map(&:id), filtrar(sort: "nome", dir: "desc").select { |p| p.nome == "Zeta" }.map(&:id)
  end

  test "extensão unaccent está habilitada no banco" do
    assert Projeto.connection.extension_enabled?("unaccent")
  end

  test "finalidade aceita só as opções da lista, ou vazio" do
    Projeto::FINALIDADES.each do |finalidade|
      projeto = Projeto.new(quadro_id: @quadro.id, nome: "X", finalidade: finalidade, finalidade_outro: "Extensão")
      assert projeto.valid?, "deveria aceitar #{finalidade}: #{projeto.errors.full_messages}"
    end
    assert Projeto.new(quadro_id: @quadro.id, nome: "X", finalidade: "").valid?
    projeto = Projeto.new(quadro_id: @quadro.id, nome: "X", finalidade: "Doutorado")
    assert_not projeto.valid?
    assert_includes projeto.errors[:finalidade], "não é válida"
  end

  test "lista de finalidades com rótulos em português" do
    assert_equal %w[tcc mestrado pos_graduacao uso_interno outro], Projeto::FINALIDADES
    assert_equal [ "TCC", "Mestrado", "Pós-graduação", "Uso interno", "Outro" ], Projeto::FINALIDADES.map { |f| Projeto.rotulo_finalidade(f) }
    assert_equal [ [ "TCC", "tcc" ], [ "Mestrado", "mestrado" ], [ "Pós-graduação", "pos_graduacao" ], [ "Uso interno", "uso_interno" ], [ "Outro", "outro" ] ],
      Projeto.opcoes_finalidade
  end

  test "finalidade outro exige o texto digitado" do
    projeto = Projeto.new(quadro_id: @quadro.id, nome: "X", finalidade: "outro", finalidade_outro: "  ")
    assert_not projeto.valid?
    assert_includes projeto.errors[:finalidade_outro], "não pode ficar em branco"
  end

  test "finalidade diferente de outro limpa o texto livre ao salvar" do
    projeto = @quadro.projetos.create!(nome: "X", finalidade: "outro", finalidade_outro: "Extensão")
    projeto.update!(finalidade: "tcc")
    assert_nil Projeto.find(projeto.id).finalidade_outro
  end

  test "rotulo_finalidade mostra o texto digitado quando é outro" do
    assert_equal "Extensão", Projeto.new(finalidade: "outro", finalidade_outro: "Extensão").rotulo_finalidade
    assert_equal "Pós-graduação", Projeto.new(finalidade: "pos_graduacao").rotulo_finalidade
    assert_nil Projeto.new(finalidade: nil).rotulo_finalidade
  end

  test "banco recusa finalidade fora da lista mas aceita nula" do
    assert Projeto.insert!({ quadro_id: @quadro.id, nome: "Y", finalidade: nil })
    assert_raises(ActiveRecord::StatementInvalid) { Projeto.insert!({ quadro_id: @quadro.id, nome: "X", finalidade: "Doutorado" }) }
  end

  test "busca_geral procura em todos os quadros, semestre mais recente primeiro e depois nome" do
    antigo = quadro_do_semestre("2026.1")
    antigo.projetos.create!(nome: "Beta busca")
    antigo.projetos.create!(nome: "Álfa busca")
    @quadro.projetos.create!(nome: "Gama busca")

    resultado = Projeto.busca_geral(q: "BUSCA")
    assert_kind_of ActiveRecord::Relation, resultado
    assert_equal [ "Gama busca", "Álfa busca", "Beta busca" ], resultado.map(&:nome)
    assert resultado.first.association(:quadro).loaded?, "quadro deve vir carregado junto"
  end

  test "busca_geral filtra por status e ignora status inválido" do
    assert_equal [ "Nosso Lar" ], Projeto.busca_geral(q: "marina", status: "concluido").map(&:nome)
    assert_empty Projeto.busca_geral(q: "marina", status: "em_andamento")
    assert_equal [ "Nosso Lar" ], Projeto.busca_geral(q: "marina", status: "xyz").map(&:nome)
  end

  def mudar_etapas(projeto, estados)
    estados.each { |nome, estado| projeto.etapas.find_by!(nome: nome).update!(estado: estado) }
    projeto.reload
  end

  test "projeto novo nasce com as 5 etapas pendentes, na ordem do fluxo" do
    projeto = @quadro.projetos.create!(nome: "Com etapas")
    assert_equal Etapa::NOMES, projeto.etapas.map(&:nome)
    assert projeto.etapas.all? { |etapa| etapa.estado == "pendente" }
    assert_equal "nao_iniciado", projeto.status
  end

  test "status segue as etapas" do
    projeto = @quadro.projetos.create!(nome: "Calculado")
    assert_equal "em_andamento", mudar_etapas(projeto, "design" => "em_revisao").status
    assert_equal "nao_iniciado", mudar_etapas(projeto, "design" => "pendente").status
    assert_equal "em_andamento", mudar_etapas(projeto, "requisitos" => "concluida").status
    assert_equal "concluido", mudar_etapas(projeto, Etapa::NOMES.index_with("concluida")).status
  end

  test "não finalizado trava o cálculo e retomar volta ao calculado" do
    projeto = @quadro.projetos.create!(nome: "Pausado")
    projeto.update!(nao_finalizado: "1")
    assert_equal "nao_finalizado", mudar_etapas(projeto, "requisitos" => "concluida").status
    projeto.update!(nao_finalizado: "0")
    assert_equal "em_andamento", projeto.reload.status
  end

  test "desmarcar não finalizado em projeto que não está assim não muda nada" do
    projeto = projeto_chamado("Identifica foto")
    projeto.update!(nao_finalizado: "0")
    assert_equal "concluido", projeto.reload.status
  end

  test "cálculo lê as etapas do banco, mesmo com a associação já carregada e desatualizada" do
    projeto = @quadro.projetos.create!(nome: "Duas abas")
    projeto.etapas.load
    Etapa.find_by!(projeto: projeto, nome: "design").update!(estado: "concluida") # outra aba
    projeto.update!(nao_finalizado: "1")
    projeto.update!(nao_finalizado: "0")
    assert_equal "em_andamento", projeto.reload.status
  end

  test "recálculo respeita Não finalizado marcado por outra aba" do
    projeto = @quadro.projetos.create!(nome: "Outra aba pausou")
    design = projeto.etapas.to_a.find { |etapa| etapa.nome == "design" } # etapa.projeto é esta instância
    Projeto.find(projeto.id).update!(nao_finalizado: "1") # outra aba
    design.update!(estado: "concluida")
    assert_equal "nao_finalizado", projeto.reload.status
  end

  test "trocar etapa funciona mesmo com outro campo do projeto inválido" do
    projeto = projeto_chamado("Identifica foto")
    projeto.update_columns(finalidade: "outro", finalidade_outro: nil)
    projeto.etapas.find_by!(nome: "publicacao").update!(estado: "em_revisao")
    assert_equal "em_andamento", projeto.reload.status
  end

  test "apagar o projeto apaga as etapas" do
    projeto = @quadro.projetos.create!(nome: "Some")
    assert_difference -> { Etapa.count }, -5 do
      Projeto.where(id: projeto.id).delete_all
    end
  end

  test "etapas_concluidas conta as etapas concluídas" do
    assert_equal 5, projeto_chamado("Identifica foto").etapas_concluidas
    assert_equal 0, projeto_chamado("Biomedcells 2.0").etapas_concluidas
  end
end
