module QuadrosHelper
  def link_ordenacao(rotulo, coluna, quadro:, filtros:)
    coluna_atual = filtros[:sort].presence_in(Projeto::COLUNAS_ORDENAVEIS) || "nome"
    ativa = coluna_atual == coluna
    descendente = ativa && filtros[:dir] == "desc"
    seta = ativa ? (descendente ? "↓" : "↑") : "↕"

    link_to quadro_path(quadro, filtros.merge(sort: coluna, dir: descendente ? "asc" : (ativa ? "desc" : "asc"))),
      class: "inline-flex items-center gap-1 hover:text-primary-700",
      aria: { sort: (ativa ? (descendente ? "descending" : "ascending") : nil) } do
      safe_join([ rotulo, tag.span(seta, class: ativa ? "text-primary" : "text-gray-400", aria: { hidden: true }) ])
    end
  end
end
