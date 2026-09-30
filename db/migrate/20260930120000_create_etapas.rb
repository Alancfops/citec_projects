# Cada projeto tem as 5 etapas fixas (ver Etapa::NOMES), cada uma com o próprio estado.
class CreateEtapas < ActiveRecord::Migration[8.1]
  def change
    create_table :etapas do |t|
      # Etapa não existe sem o projeto: apagar o projeto apaga as etapas.
      t.references :projeto, null: false, index: false, foreign_key: { on_delete: :cascade, deferrable: :immediate }
      t.string :nome, null: false
      t.string :estado, null: false, default: "pendente"
      t.timestamps
    end

    add_index :etapas, %i[projeto_id nome], unique: true
    add_check_constraint :etapas,
      "nome IN ('requisitos', 'design', 'desenvolvimento', 'validacao', 'publicacao')",
      name: "etapas_nome_valido"
    add_check_constraint :etapas,
      "estado IN ('pendente', 'em_andamento', 'em_revisao', 'concluida')",
      name: "etapas_estado_valido"
  end
end
