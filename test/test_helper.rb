ENV["RAILS_ENV"] ||= "test"
require_relative "../config/environment"
require "rails/test_help"

module ActiveSupport
  class TestCase
    parallelize(workers: :number_of_processors)

    setup { DadosMock.resetar! }

    def projeto_chamado(nome)
      Projeto.all.find { |projeto| projeto.nome == nome } || raise("projeto #{nome.inspect} não está na semente")
    end

    def quadro_do_semestre(semestre)
      Quadro.all.find { |quadro| quadro.semestre == semestre } || raise("quadro #{semestre} não está na semente")
    end
  end
end
