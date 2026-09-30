module EtapasHelper
  # Mesmas cores dos status equivalentes; "Em revisão" usa o amarelo da marca (contraste AA).
  CLASSES_ESTADO = {
    "pendente" => ProjetosHelper::CLASSES_STATUS["nao_iniciado"],
    "em_andamento" => ProjetosHelper::CLASSES_STATUS["em_andamento"],
    "em_revisao" => "bg-accent-50 border-accent-200 text-accent-800",
    "concluida" => ProjetosHelper::CLASSES_STATUS["concluido"]
  }.freeze

  def classes_estado(estado)
    CLASSES_ESTADO.fetch(estado, CLASSES_ESTADO["pendente"])
  end
end
