class CreateQuadros < ActiveRecord::Migration[8.1]
  def change
    create_table :quadros do |t|
      t.string :semestre, null: false
      t.timestamps
    end

    add_index :quadros, :semestre, unique: true
    add_check_constraint :quadros, "semestre ~ '^[0-9]{4}\\.[12]$'", name: "quadros_semestre_formato"
  end
end
