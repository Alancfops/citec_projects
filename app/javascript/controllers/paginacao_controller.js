import { Controller } from "@hotwired/stimulus"

// No turbo-frame da lista: ao trocar de página, a lista nova carrega no lugar, mas a rolagem
// ficaria no rodapé e o foco se perderia com o link removido. Leva os dois ao início da lista.
// Sem JS, o link navega a página inteira e o navegador já volta ao topo.
export default class extends Controller {
  trocar(event) {
    // Ctrl/Cmd/Shift+clique abre em outra aba: nenhuma troca acontece neste frame.
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return
    this.trocandoPagina = true
  }

  cancelar() {
    this.trocandoPagina = false
  }

  carregou() {
    if (!this.trocandoPagina) return
    this.trocandoPagina = false

    const reduzir = window.matchMedia("(prefers-reduced-motion: reduce)").matches
    this.element.scrollIntoView({ block: "start", behavior: reduzir ? "auto" : "smooth" })
    this.element.focus({ preventScroll: true })
  }
}
