require "active_support/core_ext/integer/time"

Rails.application.configure do
  # Settings specified here will take precedence over those in config/application.rb.

  # Code is not reloaded between requests.
  config.enable_reloading = false

  # Eager load code on boot for better performance and memory savings (ignored by Rake tasks).
  config.eager_load = true

  # Full error reports are disabled.
  config.consider_all_requests_local = false

  # Turn on fragment caching in view templates.
  config.action_controller.perform_caching = true

  # Cache assets for far-future expiry since they are all digest stamped.
  config.public_file_server.headers = { "cache-control" => "public, max-age=#{1.year.to_i}" }

  # Enable serving of images, stylesheets, and JavaScripts from an asset server.
  # config.asset_host = "http://assets.example.com"

  # Deploy sem Docker: systemd + Puma atrás de um proxy reverso (ver docs/deploy.md).
  # Seguro por padrão; RAILS_ASSUME_SSL=false / RAILS_FORCE_SSL=false só se o servidor não tiver HTTPS.
  health_check = ->(request) { request.path == "/up" }

  # O proxy reverso termina o TLS e repassa em HTTP para o Puma.
  config.assume_ssl = ENV.fetch("RAILS_ASSUME_SSL", "true") != "false"

  # Redireciona para HTTPS, usa Strict-Transport-Security e cookies seguros.
  config.force_ssl = ENV.fetch("RAILS_FORCE_SSL", "true") != "false"
  config.ssl_options = { redirect: { exclude: health_check } }

  # Log to STDOUT with the current request id as a default log tag.
  config.log_tags = [ :request_id ]
  config.logger   = ActiveSupport::TaggedLogging.logger(STDOUT)

  # Change to "debug" to log everything (including potentially personally-identifiable information!).
  config.log_level = ENV.fetch("RAILS_LOG_LEVEL", "info")

  # Prevent health checks from clogging up the logs.
  config.silence_healthcheck_path = "/up"

  # Don't log any deprecations.
  config.active_support.report_deprecations = false

  # Replace the default in-process memory cache store with a durable alternative.
  # config.cache_store = :mem_cache_store

  # Replace the default in-process and non-durable queuing backend for Active Job.
  # config.active_job.queue_adapter = :resque

  # Enable locale fallbacks for I18n (makes lookups for any locale fall back to
  # the I18n.default_locale when a translation cannot be found).
  config.i18n.fallbacks = true

  # Proteção contra ataques pelo cabeçalho Host: RAILS_ALLOWED_HOSTS="projetos.exemplo.edu.br,outro.host".
  # Sem a variável, qualquer host é aceito — defina-a no servidor.
  config.hosts.concat(ENV.fetch("RAILS_ALLOWED_HOSTS", "").split(",").map(&:strip).reject(&:empty?))
  config.host_authorization = { exclude: health_check }

  # Não reescrever db/schema.rb ao migrar em produção.
  config.active_record.dump_schema_after_migration = false
end
