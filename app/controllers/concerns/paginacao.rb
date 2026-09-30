# Paginação por offset com o pagy. Os links de página são montados só com os parâmetros
# permitidos (params:) e sobre o caminho informado (path:) — não sobre a URL da requisição atual,
# que pode ser a de um projeto aberto no painel.
module Paginacao
  extend ActiveSupport::Concern
  include Pagy::Method

  POR_PAGINA = 50

  private

  # Página além da última (link antigo, filtro que encolheu o resultado) mostra a última; inválida mostra a primeira.
  def paginar(relation, path:, params:)
    opcoes = { limit: POR_PAGINA, request: { base_url: request.base_url, path: path, params: params.stringify_keys } }
    pagina, registros = pagy(:offset, relation, **opcoes)
    return [ pagina, registros ] if pagina.page <= pagina.last

    pagy(:offset, relation, **opcoes, page: pagina.last, count: pagina.count)
  end
end
