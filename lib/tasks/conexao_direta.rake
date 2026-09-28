# O PgBouncer do Neon (URL pooled) roda em modo transação: não mantém estado de sessão, o que
# quebra os advisory locks que o Rails usa para impedir migrações concorrentes. Por isso toda
# tarefa db:* (migrate, schema:load, seed, rollback...) troca para a URL direta antes de ler a
# configuração do banco. A aplicação (servidor/console) continua na URL pooled.
namespace :db do
  task :usar_conexao_direta do
    direta = ENV["DATABASE_URL_UNPOOLED"]
    ENV["DATABASE_URL"] = direta if direta.present?
  end
end

Rake::Task["db:load_config"].enhance([ "db:usar_conexao_direta" ])
