class AddFinalidadeOutroToProjetos < ActiveRecord::Migration[8.1]
  def change
    # Texto livre usado só quando finalidade = "outro".
    add_column :projetos, :finalidade_outro, :string
  end
end
