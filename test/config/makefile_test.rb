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

  test "make migrate-prod migra em produção pela conexão direta" do
    saida, status = make("-n", "migrate-prod", ambiente: { "DATABASE_URL_UNPOOLED" => "postgres://x@127.0.0.1:1/y" })
    assert status.success?, saida
    assert_includes saida, "RAILS_ENV=production bin/rails db:migrate"
  end

  test "make migrate-prod recusa rodar sem DATABASE_URL_UNPOOLED" do
    saida, status = make("migrate-prod", ambiente: { "DATABASE_URL_UNPOOLED" => nil })
    assert_not status.success?
    assert_includes saida, "DATABASE_URL_UNPOOLED"
  end
end
