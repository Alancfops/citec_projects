// Configure your import map in config/importmap.rb. Read more: https://github.com/rails/importmap-rails
import { Turbo } from "@hotwired/turbo-rails"
import "controllers"

// Durante o envio, o botão fica aria-disabled (e ignora cliques repetidos) em vez de disabled:
// um botão desabilitado perde o foco, e quem usa teclado voltaria ao topo a cada troca de estado.
Turbo.config.forms.submitter = "aria-disabled"
