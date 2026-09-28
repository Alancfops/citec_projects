class CreateProjetos < ActiveRecord::Migration[8.1]
  def change
    create_table :projetos do |t|
      # Sem on_delete: quadro é histórico permanente, o banco recusa apagar quadro com projetos.
      # DEFERRABLE INITIALLY IMMEDIATE: checa a cada comando como uma FK comum, mas permite adiar
      # a checagem na carga das fixtures (o papel do Neon não é superusuário; ver test_helper).
      t.references :quadro, null: false, foreign_key: { deferrable: :immediate }
      t.string :nome, null: false
      t.string :professor_cliente
      t.string :aluno_solicitante
      t.string :curso_setor_solicitante
      t.string :finalidade
      t.string :orientador
      t.string :devs_responsaveis, array: true, null: false, default: []
      t.string :status, null: false, default: "nao_iniciado"
      t.timestamps
    end

    add_check_constraint :projetos,
      "status IN ('nao_iniciado', 'em_andamento', 'concluido', 'nao_finalizado')",
      name: "projetos_status_valido"
  end
end
