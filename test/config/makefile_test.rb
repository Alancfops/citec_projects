require "test_helper"
require "open3"

# Alvos de produção do Makefile, conferidos a seco (make -n) — nada roda contra o banco.
class MakefileTest < ActiveSupport::TestCase
  def make(*argumentos, ambiente: {})
    Open3.capture2e(ambiente, "make", *argumentos, chdir: Rails.root.to_s)
  end

  test "make assets pré-compila os assets de produção sem precisar das chaves reais" do
    saida, status = make("-n", "assets")
    assert status.success?, saida
    assert_includes saida, "RAILS_ENV=production SECRET_KEY_BASE_DUMMY=1 bin/rails assets:precompile"
  end

  test "make migrate-prod migra em produção com o DATABASE_URL do servidor" do
    saida, status = make("-n", "migrate-prod", ambiente: { "DATABASE_URL" => "postgresql:///citec_production" })
    assert status.success?, saida
    assert_includes saida, "RAILS_ENV=production bin/rails db:migrate"
  end

  test "make migrate-prod recusa rodar sem DATABASE_URL" do
    saida, status = make("migrate-prod", ambiente: { "DATABASE_URL" => nil })
    assert_not status.success?
    assert_includes saida, "DATABASE_URL"
  end

  test "make backup-prod gera um dump com data e apaga os mais velhos que o prazo" do
    saida, status = make("-n", "backup-prod", "BACKUP_DIR=/tmp/citec-backups", "BACKUP_DIAS=7",
                         ambiente: { "DATABASE_URL" => "postgresql:///citec_production" })
    assert status.success?, saida
    assert_match %r{pg_dump --format=custom --no-owner --file=/tmp/citec-backups/citec-.*\.dump}, saida
    assert_includes saida, "find /tmp/citec-backups -name 'citec-*.dump' -mtime +7 -delete"
  end

  test "make backup-prod recusa rodar sem DATABASE_URL" do
    saida, status = make("backup-prod", ambiente: { "DATABASE_URL" => nil })
    assert_not status.success?
    assert_includes saida, "DATABASE_URL"
  end
end
