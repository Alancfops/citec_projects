class EtapasController < ApplicationController
  include CarregaQuadro # filtros_atuais: os links devolvidos mantêm busca/ordem/página

  def update
    @projeto = Projeto.find(params[:projeto_id])
    @etapa = @projeto.etapas.find(params[:id]) # etapa de outro projeto: 404
    @filtros = filtros_atuais
    salva = @etapa.update(params.expect(etapa: [ :estado ]))
    @projeto.reload

    respond_to do |format|
      format.turbo_stream { render status: salva ? :ok : :unprocessable_content }
      format.html { salva ? redirect_to(projeto_path(@projeto)) : head(:unprocessable_content) }
    end
  end
end
