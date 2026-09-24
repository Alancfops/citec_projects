# Fase 1: model em memória (ActiveModel). Na fase 2 vira ApplicationRecord com a mesma interface.
class Quadro
  include ActiveModel::Model
  include ActiveModel::Attributes

  FORMATO_SEMESTRE = /\A\d{4}\.[12]\z/

  attribute :id, :integer
  attribute :semestre, :string

  validates :semestre, format: { with: FORMATO_SEMESTRE, message: "deve estar no formato AAAA.1 ou AAAA.2" }
  validate :semestre_unico

  class << self
    def all = DadosMock.quadros

    def find(id)
      all.find { |quadro| quadro.id == id.to_i } || raise(RegistroNaoEncontrado, "Quadro #{id} não encontrado")
    end

    def recentes_primeiro = all.sort_by(&:semestre).reverse
    def vigente = recentes_primeiro.first
    def vigente! = DadosMock.transacao { vigente || create(semestre: semestre_para(Date.current)) }
    def semestre_para(data) = "#{data.year}.#{data.month <= 6 ? 1 : 2}"
    def proximo_semestre_sugerido = vigente&.proximo_semestre || semestre_para(Date.current)

    def create(atributos)
      new(atributos).tap(&:save)
    end
  end

  def save
    DadosMock.transacao do
      return false unless valid?

      DadosMock.salvar_quadro(self)
      true
    end
  end

  def persisted? = id.present?
  def projetos = Projeto.all.select { |projeto| projeto.quadro_id == id }

  def contagens_por_status
    contagens = projetos.map(&:status).tally
    Projeto::STATUS.index_with { |status| contagens.fetch(status, 0) }
  end

  def proximo_semestre
    ano, periodo = semestre.split(".").map(&:to_i)
    periodo == 1 ? "#{ano}.2" : "#{ano + 1}.1"
  end

  def vigente? = self == self.class.vigente
  def ==(outro) = outro.is_a?(Quadro) && id.present? && outro.id == id
  alias eql? ==
  def hash = id.hash
  def to_s = semestre.to_s

  private

  def semestre_unico
    return unless self.class.all.any? { |quadro| quadro.semestre == semestre && quadro.id != id }

    errors.add(:semestre, "já existe")
  end
end
