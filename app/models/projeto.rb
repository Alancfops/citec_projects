# Fase 1: model em memória (ActiveModel). Na fase 2 vira ApplicationRecord com a mesma interface.
class Projeto
  include ActiveModel::Model
  include ActiveModel::Attributes

  STATUS = %w[nao_iniciado em_andamento concluido nao_finalizado].freeze
  ROTULOS_STATUS = {
    "nao_iniciado" => "Não iniciado",
    "em_andamento" => "Em andamento",
    "concluido" => "Concluído",
    "nao_finalizado" => "Não finalizado"
  }.freeze
  CAMPOS_TEXTO = %i[nome professor_cliente aluno_solicitante curso_setor_solicitante finalidade orientador].freeze
  COLUNAS_ORDENAVEIS = %w[nome professor devs status].freeze
  ATRIBUTO_POR_COLUNA = { "nome" => :nome, "professor" => :professor_cliente, "devs" => :devs_texto }.freeze

  attribute :id, :integer
  attribute :quadro_id, :integer
  CAMPOS_TEXTO.each { |campo| attribute campo, :string }
  attribute :devs_responsaveis, default: -> { [] }
  attribute :status, :string, default: "nao_iniciado"

  validates :nome, presence: { message: "não pode ficar em branco" }
  validates :status, inclusion: { in: STATUS, message: "não é válido" }

  STATUS.each { |valor| define_method(:"#{valor}?") { status == valor } }

  class << self
    def all = DadosMock.projetos

    def find(id)
      all.find { |projeto| projeto.id == id.to_i } || raise(RegistroNaoEncontrado, "Projeto #{id} não encontrado")
    end

    def rotulo_status(status) = ROTULOS_STATUS.fetch(status.to_s, status.to_s)

    def normalizar(texto)
      texto.to_s.unicode_normalize(:nfd).gsub(/\p{Mn}/, "").downcase.strip
    end

    def filtrar(projetos, q: nil, status: nil, sort: nil, dir: nil)
      resultado = projetos
      resultado = resultado.select { |projeto| projeto.status == status } if STATUS.include?(status)
      resultado = resultado.select { |projeto| projeto.corresponde?(q) } if q.present?
      ordenar(resultado, sort, dir)
    end

    private

    def ordenar(projetos, coluna, direcao)
      chave = if coluna == "status"
        ->(projeto) { STATUS.index(projeto.status) }
      else
        atributo = ATRIBUTO_POR_COLUNA.fetch(coluna, :nome)
        ->(projeto) { normalizar(projeto.public_send(atributo)).presence }
      end

      com_valor, vazios = projetos.partition { |projeto| !chave.call(projeto).nil? }
      ordenados = com_valor.sort_by { |projeto| [ chave.call(projeto), projeto.id ] }
      ordenados.reverse! if direcao == "desc"
      ordenados + vazios.sort_by(&:id)
    end
  end

  def save
    CAMPOS_TEXTO.each { |campo| public_send(:"#{campo}=", public_send(campo).to_s.strip.presence) }

    DadosMock.transacao do
      return false unless valid?

      DadosMock.salvar_projeto(self)
      true
    end
  end

  def update(atributos)
    assign_attributes(atributos)
    save
  end

  def persisted? = id.present?
  def quadro = Quadro.find(quadro_id)
  def rotulo_status = self.class.rotulo_status(status)
  def devs_texto = devs_responsaveis.join(", ")

  def devs_texto=(texto)
    self.devs_responsaveis = texto.to_s.split(",").map(&:strip).reject(&:empty?)
  end

  def corresponde?(termo)
    alvo = self.class.normalizar(termo)
    [ nome, professor_cliente, devs_texto ].any? { |valor| self.class.normalizar(valor).include?(alvo) }
  end
end
