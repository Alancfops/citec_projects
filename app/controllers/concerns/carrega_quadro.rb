module CarregaQuadro
  extend ActiveSupport::Concern
  include Paginacao

  PARAMETROS_FILTRO = %i[q status sort dir page].freeze

  private

  def carregar_quadro(quadro)
    @quadro = quadro
    @filtros = filtros_atuais
    @quadros = Quadro.recentes_primeiro
    @pagy, @projetos = paginar(quadro.projetos.filtrar(**@filtros.except(:page)), path: quadro_path(quadro), params: @filtros)
    @contagens = quadro.contagens_por_status
  end

  def filtros_atuais
    params.slice(*PARAMETROS_FILTRO).permit(*PARAMETROS_FILTRO).to_h.symbolize_keys
  end
end
