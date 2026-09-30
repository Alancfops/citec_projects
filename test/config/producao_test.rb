require "test_helper"
require "open3"

# Sobe a configuração de produção num processo separado, com um banco fictício (nenhuma conexão
# é aberta), e confere o que o servidor da faculdade vai controlar por variáveis de ambiente.
class ProducaoTest < ActiveSupport::TestCase
  AMBIENTE_BASE = {
    "RAILS_ENV" => "production",
    "SECRET_KEY_BASE" => "chave-so-para-teste",
    "DATABASE_URL" => "postgres://ninguem@127.0.0.1:1/banco_inexistente",
    "DATABASE_URL_UNPOOLED" => nil,
    "NEON_BRANCH" => nil,
    "RAILS_FORCE_SSL" => nil,
    "RAILS_ASSUME_SSL" => nil,
    "RAILS_ALLOWED_HOSTS" => nil
  }.freeze

  INSPECAO = <<~RUBY
    config = Rails.application.config
    puts JSON.generate(
      force_ssl: config.force_ssl,
      assume_ssl: config.assume_ssl,
      hosts: config.hosts.map(&:to_s),
      host_authorization_exclui_up: config.host_authorization[:exclude]&.call(Struct.new(:path).new("/up")),
      ssl_redirect_exclui_up: config.ssl_options.dig(:redirect, :exclude)&.call(Struct.new(:path).new("/up")),
      bancos: ActiveRecord::Base.configurations.configs_for(env_name: "production").map(&:name),
      prepared_statements: ActiveRecord::Base.configurations.configs_for(env_name: "production").first.configuration_hash[:prepared_statements],
      fila: ActiveJob::Base.queue_adapter_name,
      cache: Rails.cache.class.name,
      log_em_stdout: Rails.logger.broadcasts.any? { |l| l.instance_variable_get(:@logdev)&.dev == STDOUT }
    )
  RUBY

  def producao(ambiente = {})
    saida, erros, status = Open3.capture3(AMBIENTE_BASE.merge(ambiente), "bin/rails", "runner", INSPECAO, chdir: Rails.root.to_s)
    assert status.success?, erros
    JSON.parse(saida.lines.last)
  end

  def binds_do_puma(ambiente = {})
    codigo = 'require "json"; require "puma"; require "puma/configuration"; c = Puma::Configuration.new({ config_files: ["config/puma.rb"] }); c.clamp; puts c.options[:binds].to_json'
    saida, erros, status = Open3.capture3(ambiente, "bundle", "exec", "ruby", "-e", codigo, chdir: Rails.root.to_s)
    assert status.success?, erros
    JSON.parse(saida)
  end

  test "por padrão produção é segura: força e assume SSL, logs no STDOUT" do
    config = producao
    assert config["force_ssl"]
    assert config["assume_ssl"]
    assert config["log_em_stdout"]
  end

  test "SSL pode ser desligado por variável quando o servidor não termina TLS" do
    config = producao("RAILS_FORCE_SSL" => "false", "RAILS_ASSUME_SSL" => "false")
    assert_not config["force_ssl"]
    assert_not config["assume_ssl"]
  end

  test "hosts permitidos vêm do ambiente e o health check fica de fora" do
    config = producao("RAILS_ALLOWED_HOSTS" => "projetos.cesmac.edu.br, citec.local")
    assert_equal %w[projetos.cesmac.edu.br citec.local], config["hosts"]
    assert config["host_authorization_exclui_up"]
    assert config["ssl_redirect_exclui_up"]
  end

  test "um banco só, sem Solid Queue/Cache/Cable, sem prepared statements (PgBouncer do Neon)" do
    config = producao
    assert_equal [ "primary" ], config["bancos"]
    assert_equal false, config["prepared_statements"]
    assert_equal "async", config["fila"]
    assert_no_match(/Solid/, config["cache"])
  end

  test "puma escuta em todas as interfaces por padrão e só no host indicado quando configurado" do
    assert_equal [ "tcp://127.0.0.1:4000" ], binds_do_puma("PORT" => "4000", "PUMA_BIND_HOST" => "127.0.0.1")
    assert_equal 1, binds_do_puma("PORT" => "4000").size
  end
end
