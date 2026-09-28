import { Controller } from "@hotwired/stimulus"

// Envia o formulário sozinho: na hora (radio/select) ou após uma pausa na digitação (busca).
export default class extends Controller {
  static values = { atraso: { type: Number, default: 300 } }

  disconnect() {
    clearTimeout(this.timeout)
  }

  agora() {
    clearTimeout(this.timeout)
    this.element.requestSubmit()
  }

  comAtraso() {
    clearTimeout(this.timeout)
    this.timeout = setTimeout(() => this.element.requestSubmit(), this.atrasoValue)
  }
}
