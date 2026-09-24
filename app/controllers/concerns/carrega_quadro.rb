module CarregaQuadro
  extend ActiveSupport::Concern

  PARAMETROS_FILTRO = %i[q status sort dir].freeze

  private

  def carregar_quadro(quadro)
    @quadro = quadro
    @quadros = Quadro.recentes_primeiro
    @filtros = params.slice(*PARAMETROS_FILTRO).permit(*PARAMETROS_FILTRO).to_h.symbolize_keys
    @projetos = Projeto.filtrar(quadro.projetos, **@filtros)
    @contagens = quadro.contagens_por_status
  end
end
