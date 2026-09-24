class ProjetosController < ApplicationController
  include CarregaQuadro

  before_action :definir_projeto, only: %i[show]

  def show
    preparar_pagina(@projeto.quadro)
  end

  private

  def definir_projeto
    @projeto = Projeto.find(params[:id])
  end

  # Requisição do frame "painel" só precisa do painel; acesso direto pela URL precisa do quadro inteiro atrás.
  def preparar_pagina(quadro)
    carregar_quadro(quadro) unless turbo_frame_request?
  end
end
