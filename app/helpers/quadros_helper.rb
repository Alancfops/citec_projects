module QuadrosHelper
  def link_ordenacao(rotulo, coluna, quadro:, filtros:)
    coluna_atual = filtros[:sort].presence_in(Projeto::COLUNAS_ORDENAVEIS) || "nome"
    ativa = coluna_atual == coluna
    descendente = ativa && filtros[:dir] == "desc"

    # Reordenar volta para a primeira página.
    link_to quadro_path(quadro, filtros.except(:page).merge(sort: coluna, dir: descendente ? "asc" : (ativa ? "desc" : "asc"))),
      class: "inline-flex items-center gap-1.5 hover:text-primary-700",
      aria: { sort: (ativa ? (descendente ? "descending" : "ascending") : nil) } do
      icone = if ativa
        tag.span(descendente ? "↓" : "↑", class: "text-primary", aria: { hidden: true })
      else
        image_tag("icones/ordenar.svg", alt: "", width: 14, height: 14)
      end
      safe_join([ rotulo, icone ])
    end
  end
end
