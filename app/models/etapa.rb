class Etapa < ApplicationRecord
  ROTULOS_NOME = {
    "requisitos" => "Requisitos",
    "design" => "Design",
    "desenvolvimento" => "Desenvolvimento",
    "validacao" => "Validação",
    "publicacao" => "Publicação"
  }.freeze
  NOMES = ROTULOS_NOME.keys.freeze
  ROTULOS_ESTADO = {
    "pendente" => "Pendente",
    "em_andamento" => "Em andamento",
    "em_revisao" => "Em revisão",
    "concluida" => "Concluída"
  }.freeze
  ESTADOS = ROTULOS_ESTADO.keys.freeze

  belongs_to :projeto

  validates :nome, inclusion: { in: NOMES, message: "não é válida" }, uniqueness: { scope: :projeto_id }
  validates :estado, inclusion: { in: ESTADOS, message: "não é válido" }

  after_update -> { projeto.recalcular_status! }, if: :saved_change_to_estado?

  class << self
    # Etapas coerentes com o status de um projeto que ainda não tinha etapas (projeto novo, fixtures).
    def estados_iniciais(status_projeto)
      case status_projeto.to_s
      when "concluido" then NOMES.index_with("concluida")
      when "em_andamento" then NOMES.index_with("pendente").merge("requisitos" => "em_andamento")
      else NOMES.index_with("pendente")
      end
    end

    def opcoes_estado = ROTULOS_ESTADO.map { |chave, rotulo| [ rotulo, chave ] }
  end

  def rotulo_nome = ROTULOS_NOME.fetch(nome, nome)
  def rotulo_estado = ROTULOS_ESTADO.fetch(estado, estado)
  def concluida? = estado == "concluida"

  # Criada e nunca mexida: created_at == updated_at (o card esconde o "atualizado em").
  def alterada? = updated_at.present? && created_at.present? && updated_at > created_at
end
