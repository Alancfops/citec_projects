class Quadro < ApplicationRecord
  FORMATO_SEMESTRE = /\A\d{4}\.[12]\z/

  # Histórico permanente: quadro com projetos não é apagado (a FK no banco também recusa).
  has_many :projetos, dependent: :restrict_with_exception

  validates :semestre, format: { with: FORMATO_SEMESTRE, message: "deve estar no formato AAAA.1 ou AAAA.2" }
  validates :semestre, uniqueness: { message: "já existe" }

  scope :recentes_primeiro, -> { order(semestre: :desc) }

  class << self
    def vigente = recentes_primeiro.first
    # create_or_find_by! resolve a corrida de dois acessos simultâneos com o banco vazio.
    def vigente! = vigente || create_or_find_by!(semestre: semestre_para(Date.current))
    def semestre_para(data) = "#{data.year}.#{data.month <= 6 ? 1 : 2}"
    def proximo_semestre_sugerido = vigente&.proximo_semestre || semestre_para(Date.current)
  end

  # Dois cliques simultâneos passam pela validação de unicidade; o índice único recusa o segundo.
  def save(...)
    super
  rescue ActiveRecord::RecordNotUnique
    errors.add(:semestre, "já existe")
    false
  end

  # Conta em Ruby: a página do quadro já carregou os projetos, então não custa outra ida ao banco.
  def contagens_por_status
    contagens = projetos.map(&:status).tally
    Projeto::STATUS.index_with { |status| contagens.fetch(status, 0) }
  end

  def proximo_semestre
    ano, periodo = semestre.split(".").map(&:to_i)
    periodo == 1 ? "#{ano}.2" : "#{ano + 1}.1"
  end

  def vigente? = self == self.class.vigente
  def to_s = semestre.to_s
end
