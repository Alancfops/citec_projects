module ApplicationHelper
  def valor_ou_traco(valor)
    valor.presence || tag.span("—", class: "text-gray-400")
  end
end
