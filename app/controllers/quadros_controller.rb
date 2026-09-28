class QuadrosController < ApplicationController
  include CarregaQuadro

  def show
    carregar_quadro(params[:id] ? Quadro.find(params[:id]) : Quadro.vigente!)
  end

  def create
    esperado = Quadro.proximo_semestre_sugerido
    unless params[:semestre] == esperado
      return redirect_to root_path, alert: "O próximo semestre é #{esperado}. Atualize a página e tente de novo."
    end

    quadro = Quadro.create(semestre: esperado)
    if quadro.persisted?
      redirect_to root_path, notice: "Quadro #{quadro} criado. Os semestres anteriores continuam no histórico."
    else
      redirect_to root_path, alert: "Não foi possível criar o quadro #{esperado}: #{quadro.errors.full_messages.to_sentence}"
    end
  end
end
