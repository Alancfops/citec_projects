class Projeto < ApplicationRecord
  STATUS = %w[nao_iniciado em_andamento concluido nao_finalizado].freeze
  ROTULOS_STATUS = {
    "nao_iniciado" => "Não iniciado",
    "em_andamento" => "Em andamento",
    "concluido" => "Concluído",
    "nao_finalizado" => "Não finalizado"
  }.freeze
  ROTULOS_FINALIDADE = {
    "tcc" => "TCC",
    "mestrado" => "Mestrado",
    "pos_graduacao" => "Pós-graduação",
    "uso_interno" => "Uso interno",
    "outro" => "Outro"
  }.freeze
  FINALIDADES = ROTULOS_FINALIDADE.keys.freeze
  CAMPOS_TEXTO = %i[nome professor_cliente aluno_solicitante curso_setor_solicitante finalidade
                    finalidade_outro orientador].freeze

  # Expressões SQL fixas (nada vindo do usuário): texto sem acento e em minúsculas, para busca e ordenação.
  DEVS_SQL = "array_to_string(projetos.devs_responsaveis, ', ')"
  TEXTO_BUSCAVEL_SQL = [ "projetos.nome", "projetos.professor_cliente", DEVS_SQL ]
    .map { |expressao| "lower(unaccent(coalesce(#{expressao}, '')))" }.freeze
  EXPRESSAO_ORDENACAO_SQL = {
    "nome" => "projetos.nome",
    "professor" => "projetos.professor_cliente",
    "devs" => DEVS_SQL
  }.transform_values { |expressao| %(NULLIF(lower(unaccent(#{expressao})), '') COLLATE "C") }
    .merge("status" => "array_position(ARRAY[#{STATUS.map { |status| "'#{status}'" }.join(", ")}], projetos.status::text)")
  # Cláusulas prontas por coluna e direção: parâmetros da URL só escolhem uma delas.
  ORDENACOES = EXPRESSAO_ORDENACAO_SQL.transform_values do |expressao|
    { "asc" => Arel.sql("#{expressao} ASC NULLS LAST"), "desc" => Arel.sql("#{expressao} DESC NULLS LAST") }.freeze
  end.freeze
  COLUNAS_ORDENAVEIS = ORDENACOES.keys.freeze

  belongs_to :quadro
  has_many :etapas, -> { in_order_of(:nome, Etapa::NOMES) }, dependent: :destroy, inverse_of: :projeto

  after_create :criar_etapas

  normalizes(*CAMPOS_TEXTO, with: ->(texto) { texto.strip.presence })

  validates :nome, presence: { message: "não pode ficar em branco" }
  validates :status, inclusion: { in: STATUS, message: "não é válido" }
  validates :finalidade, inclusion: { in: FINALIDADES, message: "não é válida" }, allow_nil: true
  validates :finalidade_outro, presence: { message: "não pode ficar em branco" }, if: :outra_finalidade?

  # O texto livre só faz sentido com "Outro"; trocar a finalidade descarta o que foi digitado.
  before_validation { self.finalidade_outro = nil unless outra_finalidade? }

  STATUS.each { |valor| define_method(:"#{valor}?") { status == valor } }

  class << self
    def rotulo_status(status) = ROTULOS_STATUS.fetch(status.to_s, status.to_s)
    def rotulo_finalidade(finalidade) = ROTULOS_FINALIDADE[finalidade.to_s]
    def opcoes_finalidade = ROTULOS_FINALIDADE.map { |chave, rotulo| [ rotulo, chave ] }

    # Busca, filtro e ordenação no banco; chamado sobre uma relation (ex.: quadro.projetos.filtrar(...)).
    def filtrar(q: nil, status: nil, sort: nil, dir: nil) = com_status(status).buscar(q).ordenar_por(sort, dir)

    # Busca em todos os semestres, com o quadro carregado na mesma consulta (sem N+1 ao mostrar o semestre).
    def busca_geral(q:, status: nil)
      com_status(status).buscar(q).eager_load(:quadro)
        .order(Quadro.arel_table[:semestre].desc).ordenar_por("nome", "asc")
    end
  end

  scope :com_status, ->(status) { where(status: status) if STATUS.include?(status) }

  # Ignora caixa e acento; % e _ digitados valem como texto literal.
  scope :buscar, ->(termo) {
    next if termo.blank?

    padrao = "%#{sanitize_sql_like(termo.strip)}%"
    where(TEXTO_BUSCAVEL_SQL.map { |expressao| "#{expressao} LIKE lower(unaccent(:padrao))" }.join(" OR "), padrao: padrao)
  }

  # Vazios sempre no fim, empate desempatado por id; coluna/direção inválidas caem em nome asc.
  scope :ordenar_por, ->(coluna, direcao) {
    por_direcao = ORDENACOES.fetch(coluna, ORDENACOES["nome"])
    order(por_direcao.fetch(direcao, por_direcao["asc"]), :id)
  }

  def rotulo_status = self.class.rotulo_status(status)
  def outra_finalidade? = finalidade == "outro"

  # Para exibir: com "Outro", o que a pessoa digitou; senão o rótulo da lista (nil se vazio).
  def rotulo_finalidade = outra_finalidade? ? finalidade_outro : self.class.rotulo_finalidade(finalidade)
  # Todas pendentes = não iniciado; todas concluídas = concluído; qualquer outra mistura = em andamento.
  def status_pelas_etapas
    # Sempre do banco: com a associação já carregada, etapas.pluck leria os registros em memória.
    estados = Etapa.where(projeto_id: id).pluck(:estado)
    return "nao_iniciado" if estados.all?("pendente")
    return "concluido" if estados.all?("concluida")

    "em_andamento"
  end

  # Chamado quando uma etapa muda. "Não finalizado" é manual e trava o cálculo.
  # Grava só o status, sem validar o resto do projeto (dado antigo inválido não trava a etapa).
  # O lock recarrega o projeto e enfileira recálculos simultâneos: cada um vê as etapas que o
  # outro já gravou, e um "Não finalizado" marcado em outra aba não é sobrescrito.
  def recalcular_status!
    lock!
    return if nao_finalizado?

    novo = status_pelas_etapas
    update_columns(status: novo, updated_at: Time.current) if novo != status
  end

  # Marcado: vira "Não finalizado". Desmarcado: volta ao status calculado pelas etapas.
  def nao_finalizado=(valor)
    if ActiveModel::Type::Boolean.new.cast(valor)
      self.status = "nao_finalizado"
    elsif nao_finalizado?
      self.status = status_pelas_etapas
    end
  end

  # Para exibir (conta nas etapas já carregadas).
  def etapas_concluidas = etapas.count(&:concluida?)

  def devs_texto = devs_responsaveis.join(", ")

  def devs_texto=(texto)
    self.devs_responsaveis = texto.to_s.split(",").map(&:strip).reject(&:empty?)
  end

  private

  def criar_etapas
    agora = Time.current
    linhas = Etapa.estados_iniciais(status).map do |nome, estado|
      { projeto_id: id, nome: nome, estado: estado, created_at: agora, updated_at: agora }
    end
    Etapa.insert_all!(linhas) # sem callbacks: não recalcula o status 5 vezes
    etapas.reset
  end
end
