<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Nome curto do app (16/12/2026): a planilha da CITEC traz o título acadêmico e o Nome App; a da professora, só o
// nome do app. Guardado, liga as duas planilhas ao mesmo projeto. Nulo = sem nome do app. Sem índice: a busca é
// por trecho (LIKE '%...%', que um índice btree não usa) e a importação compara os projetos de um semestre só.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->string('nome_app', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->dropColumn('nome_app');
        });
    }
};
