# Finalidade deixa de ser texto livre e vira uma lista fixa (ver Projeto::FINALIDADES).
# Textos reconhecidos viram a chave; o resto vira "outro" com o texto original em finalidade_outro.
# Autocontida de propósito (não usa o model Projeto), para continuar rodando se o model mudar.
class ConverteFinalidadeParaLista < ActiveRecord::Migration[8.1]
  ROTULOS = {
    "tcc" => "TCC",
    "mestrado" => "Mestrado",
    "pos_graduacao" => "Pós-graduação",
    "uso_interno" => "Uso interno"
  }.freeze

  SINONIMOS = {
    "tcc" => "tcc",
    "mestrado" => "mestrado",
    "pos graduacao" => "pos_graduacao",
    "posgraduacao" => "pos_graduacao",
    "pos" => "pos_graduacao",
    "uso interno" => "uso_interno"
  }.freeze

  class ProjetoDaMigracao < ActiveRecord::Base
    self.table_name = "projetos"
  end

  class << self
    # Devolve [finalidade, finalidade_outro].
    def mapear(texto)
      original = texto.to_s.strip
      return [ nil, nil ] if original.empty?

      chave = SINONIMOS[normalizar(original)]
      chave ? [ chave, nil ] : [ "outro", original ]
    end

    def rotulo_de(finalidade, finalidade_outro)
      finalidade == "outro" ? finalidade_outro : ROTULOS[finalidade]
    end

    private

    def normalizar(texto)
      texto.unicode_normalize(:nfd).gsub(/\p{Mn}/, "").downcase.tr("-_", "  ").squeeze(" ").strip
    end
  end

  def up
    ProjetoDaMigracao.reset_column_information
    ProjetoDaMigracao.where.not(finalidade: nil).find_each do |projeto|
      finalidade, outro = self.class.mapear(projeto.finalidade)
      projeto.update_columns(finalidade: finalidade, finalidade_outro: outro)
    end
  end

  def down
    ProjetoDaMigracao.reset_column_information
    ProjetoDaMigracao.where.not(finalidade: nil).find_each do |projeto|
      projeto.update_columns(finalidade: self.class.rotulo_de(projeto.finalidade, projeto.finalidade_outro), finalidade_outro: nil)
    end
  end
end
