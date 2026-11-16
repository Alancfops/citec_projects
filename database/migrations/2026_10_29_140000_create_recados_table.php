<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Observação vira uma lista de recados (equipe, autor e data). A observação que já existia passa a ser o
// primeiro recado do projeto, da "Equipe CITEC", com a data da última alteração do projeto.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->string('equipe');
            $table->string('autor');
            $table->text('texto');
            $table->timestamps();

            $table->index(['projeto_id', 'created_at']);
        });

        DB::statement("INSERT INTO recados (projeto_id, equipe, autor, texto, created_at, updated_at)
            SELECT id, 'CITEC', 'Equipe CITEC', observacao, updated_at, updated_at FROM projetos
            WHERE observacao IS NOT NULL AND btrim(observacao) <> ''");

        Schema::table('projetos', function (Blueprint $table) {
            $table->dropColumn('observacao');
        });
    }

    // Volta só o recado mais novo de cada projeto.
    public function down(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->text('observacao')->nullable();
        });

        DB::statement('UPDATE projetos SET observacao = r.texto FROM (
            SELECT DISTINCT ON (projeto_id) projeto_id, texto FROM recados ORDER BY projeto_id, created_at DESC, id DESC
        ) r WHERE r.projeto_id = projetos.id');

        Schema::dropIfExists('recados');
    }
};
