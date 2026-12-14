<?php

use App\Models\Projeto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// A etapa Publicação sai do fluxo (14/12/2026): ficam Requisitos → Prototipagem → Desenvolvimento → Validação.
// Nenhum status piora: quem só faltava a Publicação conclui, "Não finalizado" continua (recalcularStatus o
// respeita) e quem estava em andamento só pela Publicação (planilha importada) continua em andamento.
// A permissão etapa_publicacao sai das contas personalizadas; quem só tinha ela perde também o "Mudar etapas".
return new class extends Migration
{
    private const NOMES_ANTES = ['requisitos', 'design', 'desenvolvimento', 'validacao', 'publicacao'];

    private const NOMES_DEPOIS = ['requisitos', 'design', 'desenvolvimento', 'validacao'];

    private const ETAPAS_RESTANTES = ['etapa_requisitos', 'etapa_design', 'etapa_desenvolvimento', 'etapa_validacao'];

    public function up(): void
    {
        DB::transaction(function () {
            // O status vem do conjunto de estados das etapas: só muda onde o estado da Publicação não se repete
            // em outra etapa do projeto. Os outros não são recalculados (um status antigo fora de sincronia fica).
            $afetados = DB::table('etapas')->where('nome', 'publicacao')
                ->whereNotExists(fn ($query) => $query->from('etapas as outra')->whereColumn('outra.projeto_id', 'etapas.projeto_id')
                    ->where('outra.nome', '!=', 'publicacao')->whereColumn('outra.estado', 'etapas.estado'))
                ->pluck('projeto_id');
            // Só a Publicação mexida (planilha importada): sem ela ficariam "Não iniciado".
            $soNaPublicacao = DB::table('etapas')->where('nome', 'publicacao')->where('estado', '!=', 'pendente')
                ->whereNotExists(fn ($query) => $query->from('etapas as outra')->whereColumn('outra.projeto_id', 'etapas.projeto_id')
                    ->where('outra.nome', '!=', 'publicacao')->where('outra.estado', '!=', 'pendente'))
                ->pluck('projeto_id');

            DB::table('etapas')->where('nome', 'publicacao')->delete();
            $this->trocarNomesValidos(self::NOMES_DEPOIS);
            DB::table('etapas')->whereIn('projeto_id', $soNaPublicacao)->where('nome', 'requisitos')
                ->update(['estado' => 'em_andamento']);

            Projeto::query()->whereKey($afetados)->select('id', 'status')
                ->each(fn (Projeto $projeto) => $projeto->recalcularStatus());

            $this->tirarPermissaoDaPublicacao();
        });
    }

    // Volta a etapa: concluída nos projetos concluídos, pendente nos outros. As permissões não voltam.
    public function down(): void
    {
        $this->trocarNomesValidos(self::NOMES_ANTES);
        DB::statement("INSERT INTO etapas (projeto_id, nome, estado, created_at, updated_at)
            SELECT id, 'publicacao', CASE WHEN status = 'concluido' THEN 'concluida' ELSE 'pendente' END, now(), now()
            FROM projetos ON CONFLICT (projeto_id, nome) DO NOTHING");
    }

    private function trocarNomesValidos(array $nomes): void
    {
        $lista = implode(', ', array_map(fn (string $nome) => "'{$nome}'", $nomes));
        DB::statement('ALTER TABLE etapas DROP CONSTRAINT etapas_nome_valido');
        DB::statement("ALTER TABLE etapas ADD CONSTRAINT etapas_nome_valido CHECK (nome IN ({$lista}))");
    }

    private function tirarPermissaoDaPublicacao(): void
    {
        $contas = DB::table('usuarios')->where('perfil', 'personalizado')
            ->whereJsonContains('permissoes', 'etapa_publicacao')->get(['id', 'permissoes']);

        foreach ($contas as $conta) {
            $permissoes = array_values(array_diff(json_decode($conta->permissoes, true), ['etapa_publicacao']));
            if (array_intersect($permissoes, self::ETAPAS_RESTANTES) === []) {
                $permissoes = array_values(array_diff($permissoes, ['mudar_etapas']));
            }
            DB::table('usuarios')->where('id', $conta->id)->update(['permissoes' => json_encode($permissoes)]);
        }
    }
};
