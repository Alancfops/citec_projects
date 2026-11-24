<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Nova finalidade "Doutorado"; os projetos que já existem continuam como estão.
return new class extends Migration
{
    public function up(): void
    {
        $this->trocarLista("'tcc', 'mestrado', 'doutorado', 'pos_graduacao', 'uso_interno', 'outro'");
    }

    // Falha se algum projeto já estiver como doutorado: mude a finalidade dele antes de voltar.
    public function down(): void
    {
        $this->trocarLista("'tcc', 'mestrado', 'pos_graduacao', 'uso_interno', 'outro'");
    }

    private function trocarLista(string $finalidades): void
    {
        DB::statement('ALTER TABLE projetos DROP CONSTRAINT projetos_finalidade_valida');
        DB::statement("ALTER TABLE projetos ADD CONSTRAINT projetos_finalidade_valida
            CHECK (finalidade IS NULL OR finalidade IN ({$finalidades}))");
    }
};
