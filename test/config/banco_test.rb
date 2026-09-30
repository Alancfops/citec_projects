require "test_helper"
require "open3"

# Desenvolvimento e testes usam o PostgreSQL local (nada de banco remoto); produção lê o DATABASE_URL.
class BancoTest < ActiveSupport::TestCase
  def configuracao(ambiente) = ActiveRecord::Base.configurations.configs_for(env_name: ambiente).first

  test "desenvolvimento e teste usam bancos locais com nomes próprios" do
    assert_equal "citec_development", configuracao("development").database
    # Nos testes em paralelo, cada processo ganha o próprio banco: citec_test_0, citec_test_1...
    assert_match(/\Acitec_test(_\d+)?\z/, ActiveRecord::Base.connection_db_config.database)
  end

  test "um DATABASE_URL esquecido no ambiente não desvia o desenvolvimento para outro banco" do
    # O make test recria o banco de teste: se o DATABASE_URL valesse fora da produção, apagaria o banco dele.
    codigo = "print ActiveRecord::Base.configurations.configs_for(env_name: Rails.env).first.database"
    saida, erros, status = Open3.capture3({ "DATABASE_URL" => "postgres://ninguem@127.0.0.1:1/banco_remoto" },
                                          "bin/rails", "runner", "-e", "development", codigo, chdir: Rails.root.to_s)
    assert status.success?, erros
    assert_equal "citec_development", saida.lines.last
  end
end
