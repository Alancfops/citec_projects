<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Nova finalidade "PSIC" (antes entrava como "Outro" com o texto "Psic"; a conversão vem na migração seguinte).
return new class extends Migration
{
    public function up(): void
    {
        $this->trocarLista("'tcc', 'mestrado', 'doutorado', 'pos_graduacao', 'psic', 'uso_interno', 'outro'");
    }

    // Falha se algum projeto ainda estiver como psic: a migração seguinte, ao voltar, devolve-os para "Outro".
    public function down(): void
    {
        $this->trocarLista("'tcc', 'mestrado', 'doutorado', 'pos_graduacao', 'uso_interno', 'outro'");
    }

    private function trocarLista(string $finalidades): void
    {
        DB::statement('ALTER TABLE projetos DROP CONSTRAINT projetos_finalidade_valida');
        DB::statement("ALTER TABLE projetos ADD CONSTRAINT projetos_finalidade_valida
            CHECK (finalidade IS NULL OR finalidade IN ({$finalidades}))");
    }
};
