class AddFinalidadeCheckToProjetos < ActiveRecord::Migration[8.1]
  def change
    add_check_constraint :projetos,
      "finalidade IS NULL OR finalidade IN ('tcc', 'mestrado', 'pos_graduacao', 'uso_interno', 'outro')",
      name: "projetos_finalidade_valida"
  end
end
