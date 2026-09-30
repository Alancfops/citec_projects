ENV["RAILS_ENV"] ||= "test"
require_relative "../config/environment"

require "rails/test_help"

module ActiveSupport
  class TestCase
    # Cada processo tem o próprio banco (citec_test_0, citec_test_1...), criado pelo Rails.
    parallelize(workers: :number_of_processors)

    fixtures :all

    def projeto_chamado(nome) = Projeto.find_by!(nome: nome)
    def quadro_do_semestre(semestre) = Quadro.find_by!(semestre: semestre)

    # Referência em Ruby para conferir a ordenação feita no banco (sem acento, minúsculas).
    def normalizar(texto) = texto.to_s.unicode_normalize(:nfd).gsub(/\p{Mn}/, "").downcase.strip

    def apagar_tudo!
      Projeto.delete_all
      Quadro.delete_all
    end
  end
end
