module EtapasHelper
  # Mesmas cores dos status equivalentes; "Em revisão" usa o amarelo da marca (contraste AA).
  CLASSES_ESTADO = {
    "pendente" => ProjetosHelper::CLASSES_STATUS["nao_iniciado"],
    "em_andamento" => ProjetosHelper::CLASSES_STATUS["em_andamento"],
    "em_revisao" => "bg-accent-50 border-accent-200 text-accent-800",
    "concluida" => ProjetosHelper::CLASSES_STATUS["concluido"]
  }.freeze

  # Pontos e marcadores da linha do tempo: decorativos, o rótulo do estado sempre vem junto.
  CLASSES_PONTO = {
    "pendente" => "bg-zinc-300",
    "em_andamento" => "bg-secondary",
    "em_revisao" => "bg-accent",
    "concluida" => "bg-green-600"
  }.freeze

  # Marcadores numerados da linha do tempo (texto AA sobre a cor; concluída mostra só o ✓, gráfico ≥ 3:1).
  CLASSES_MARCADOR = {
    "pendente" => "bg-zinc-200 text-zinc-700",
    "em_andamento" => "bg-secondary text-secondary-900",
    "em_revisao" => "bg-accent text-accent-900",
    "concluida" => "bg-green-600 text-white"
  }.freeze

  def classes_estado(estado)
    CLASSES_ESTADO.fetch(estado, CLASSES_ESTADO["pendente"])
  end

  def classes_ponto(estado) = CLASSES_PONTO.fetch(estado, CLASSES_PONTO["pendente"])
  def classes_marcador(estado) = CLASSES_MARCADOR.fetch(estado, CLASSES_MARCADOR["pendente"])
end
