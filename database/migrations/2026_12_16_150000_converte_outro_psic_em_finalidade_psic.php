<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Projetos "Outro" com o texto "Psic" (sem olhar acento, maiúsculas nem espaços nas pontas) passam a ser PSIC.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('projetos')
            ->where('finalidade', 'outro')
            ->whereRaw("lower(unaccent(btrim(finalidade_outro))) = 'psic'")
            ->update(['finalidade' => 'psic', 'finalidade_outro' => null]);
    }

    public function down(): void
    {
        DB::table('projetos')->where('finalidade', 'psic')->update(['finalidade' => 'outro', 'finalidade_outro' => 'PSIC']);
    }
};
