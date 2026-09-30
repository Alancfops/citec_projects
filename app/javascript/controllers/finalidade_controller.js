import { Controller } from "@hotwired/stimulus"

// O campo "Qual finalidade?" já aparece por CSS ao escolher "Outro"; aqui só levamos o foco até ele.
// Com a lista fechada, setas e letras trocam a opção a cada tecla (e disparam change): nesse caso
// não puxamos o foco, senão quem só passou por "Outro" seria tirado da lista. O campo é o próximo no Tab.
const TECLAS_DE_NAVEGACAO = /^(Arrow|Page|Home$|End$|\S$)/

export default class extends Controller {
  static targets = ["outro"]

  tecla(event) {
    this.navegandoPorTeclado = TECLAS_DE_NAVEGACAO.test(event.key)
  }

  aoEscolher(event) {
    const porTeclado = this.navegandoPorTeclado
    this.navegandoPorTeclado = false
    if (event.target.value === "outro" && !porTeclado) this.outroTarget.focus()
  }
}
