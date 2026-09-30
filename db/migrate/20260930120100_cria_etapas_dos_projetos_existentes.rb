# Projetos criados antes das etapas ganham as 5, coerentes com o status atual (mesma regra de
# Etapa.estados_iniciais). Autocontida (SQL puro), para continuar rodando se os models mudarem.
class CriaEtapasDosProjetosExistentes < ActiveRecord::Migration[8.1]
  def up
    execute <<~SQL
      INSERT INTO etapas (projeto_id, nome, estado, created_at, updated_at)
      SELECT projetos.id, etapa.nome,
             CASE
               WHEN projetos.status = 'concluido' THEN 'concluida'
               WHEN projetos.status = 'em_andamento' AND etapa.nome = 'requisitos' THEN 'em_andamento'
               ELSE 'pendente'
             END,
             now(), now()
      FROM projetos
      CROSS JOIN (VALUES ('requisitos'), ('design'), ('desenvolvimento'), ('validacao'), ('publicacao')) AS etapa(nome)
      ON CONFLICT (projeto_id, nome) DO NOTHING
    SQL
  end

  def down
    execute "DELETE FROM etapas"
  end
end
