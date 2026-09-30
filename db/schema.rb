# This file is auto-generated from the current state of the database. Instead
# of editing this file, please use the migrations feature of Active Record to
# incrementally modify your database, and then regenerate this schema definition.
#
# This file is the source Rails uses to define your schema when running `bin/rails
# db:schema:load`. When creating a new database, `bin/rails db:schema:load` tends to
# be faster and is potentially less error prone than running all of your
# migrations from scratch. Old migrations may fail to apply correctly if those
# migrations use external dependencies or application code.
#
# It's strongly recommended that you check this file into your version control system.

ActiveRecord::Schema[8.1].define(version: 2026_09_30_120000) do
  # These are extensions that must be enabled in order to support this database
  enable_extension "pg_catalog.plpgsql"
  enable_extension "unaccent"

  create_table "etapas", force: :cascade do |t|
    t.bigint "projeto_id", null: false
    t.string "nome", null: false
    t.string "estado", default: "pendente", null: false
    t.datetime "created_at", null: false
    t.datetime "updated_at", null: false
    t.index ["projeto_id", "nome"], name: "index_etapas_on_projeto_id_and_nome", unique: true
    t.check_constraint "estado::text = ANY (ARRAY['pendente'::character varying, 'em_andamento'::character varying, 'em_revisao'::character varying, 'concluida'::character varying]::text[])", name: "etapas_estado_valido"
    t.check_constraint "nome::text = ANY (ARRAY['requisitos'::character varying, 'design'::character varying, 'desenvolvimento'::character varying, 'validacao'::character varying, 'publicacao'::character varying]::text[])", name: "etapas_nome_valido"
  end

  create_table "projetos", force: :cascade do |t|
    t.bigint "quadro_id", null: false
    t.string "nome", null: false
    t.string "professor_cliente"
    t.string "aluno_solicitante"
    t.string "curso_setor_solicitante"
    t.string "finalidade"
    t.string "orientador"
    t.string "devs_responsaveis", default: [], null: false, array: true
    t.string "status", default: "nao_iniciado", null: false
    t.datetime "created_at", null: false
    t.datetime "updated_at", null: false
    t.string "finalidade_outro"
    t.index ["quadro_id"], name: "index_projetos_on_quadro_id"
    t.check_constraint "finalidade IS NULL OR (finalidade::text = ANY (ARRAY['tcc'::character varying::text, 'mestrado'::character varying::text, 'pos_graduacao'::character varying::text, 'uso_interno'::character varying::text, 'outro'::character varying::text]))", name: "projetos_finalidade_valida"
    t.check_constraint "status::text = ANY (ARRAY['nao_iniciado'::character varying::text, 'em_andamento'::character varying::text, 'concluido'::character varying::text, 'nao_finalizado'::character varying::text])", name: "projetos_status_valido"
  end

  create_table "quadros", force: :cascade do |t|
    t.string "semestre", null: false
    t.datetime "created_at", null: false
    t.datetime "updated_at", null: false
    t.index ["semestre"], name: "index_quadros_on_semestre", unique: true
    t.check_constraint "semestre::text ~ '^[0-9]{4}\\.[12]$'::text", name: "quadros_semestre_formato"
  end

  add_foreign_key "etapas", "projetos", on_delete: :cascade, deferrable: :immediate
  add_foreign_key "projetos", "quadros", deferrable: :immediate
end
