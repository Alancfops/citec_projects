class EnableUnaccent < ActiveRecord::Migration[8.1]
  def change
    # Busca que ignora acentos direto no banco (Projeto.buscar).
    enable_extension "unaccent"
  end
end
