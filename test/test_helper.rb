ENV["RAILS_ENV"] ||= "test"
require_relative "../config/environment"

# Os testes apagam e recarregam as tabelas (fixtures): só rodam contra o branch "test" do Neon.
abort "Testes só rodam no branch Neon \"test\" (confira NEON_BRANCH no .env.test)." unless ENV["NEON_BRANCH"] == "test"

require "rails/test_help"

# O Rails desliga as FKs para carregar fixtures com ALTER TABLE ... DISABLE TRIGGER ALL, que exige
# superusuário — o papel do Neon não é. As FKs são DEFERRABLE, então aqui a checagem só é adiada
# para o commit da carga, quando quadros e projetos já estão todos no banco.
module AdiaChavesEstrangeirasNasFixtures
  def disable_referential_integrity
    execute("SET CONSTRAINTS ALL DEFERRED")
    yield
  end
end
ActiveSupport.on_load(:active_record_postgresqladapter) { prepend AdiaChavesEstrangeirasNasFixtures }

module ActiveSupport
  class TestCase
    # Um banco só (Neon): sem processos paralelos, que exigiriam um banco por worker.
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
