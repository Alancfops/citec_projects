module ApplicationHelper
  def valor_ou_traco(valor)
    valor.presence || tag.span("—", class: "text-gray-400")
  end

  # Números de página da navegação: primeira, última e as vizinhas da atual, com :gap onde há salto.
  # Ex.: página 5 de 9 → [1, :gap, 4, 5, 6, :gap, 9].
  def paginas_visiveis(pagy)
    paginas = [ 1, pagy.page - 1, pagy.page, pagy.page + 1, pagy.last ].select { |pagina| pagina.between?(1, pagy.last) }.uniq.sort
    paginas.each_cons(2).with_object([ paginas.first ]) do |(anterior, pagina), serie|
      serie << :gap if pagina > anterior + 1
      serie << pagina
    end
  end
end
