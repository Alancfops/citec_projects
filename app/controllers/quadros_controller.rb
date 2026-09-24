class QuadrosController < ApplicationController
  include CarregaQuadro

  def show
    carregar_quadro(params[:id] ? Quadro.find(params[:id]) : Quadro.vigente!)
  end
end
