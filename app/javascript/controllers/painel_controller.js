import { Controller } from "@hotwired/stimulus"

// Fecha o painel lateral (✕, Esc ou clique no fundo) e devolve a URL para a do quadro.
export default class extends Controller {
  static targets = ["fechar"]
  static values = { urlFechar: String }

  connect() {
    this.fecharTarget.focus({ preventScroll: true })
  }

  fechar() {
    const frame = this.element.closest("turbo-frame")
    frame.removeAttribute("src") // permite reabrir o mesmo projeto em seguida
    frame.replaceChildren()
    window.history.replaceState(window.history.state, "", this.urlFecharValue)
  }
}
