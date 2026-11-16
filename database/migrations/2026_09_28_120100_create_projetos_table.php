<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Busca que ignora acentos direto no banco (Projeto::scopeBuscar).
        DB::statement('CREATE EXTENSION IF NOT EXISTS unaccent');

        Schema::create('projetos', function (Blueprint $table) {
            $table->id();
            // Sem cascade: quadro é histórico permanente, o banco recusa apagar quadro com projetos.
            $table->foreignId('quadro_id')->constrained('quadros');
            $table->string('nome');
            $table->string('professor_cliente')->nullable();
            $table->string('aluno_solicitante')->nullable();
            $table->string('curso_setor_solicitante')->nullable();
            $table->string('finalidade')->nullable();
            // Texto livre usado só quando finalidade = "outro".
            $table->string('finalidade_outro')->nullable();
            $table->string('orientador')->nullable();
            $table->string('status')->default('nao_iniciado');
            $table->timestamps();

            $table->index('quadro_id');
        });

        // Lista de nomes (array nativo do Postgres), lida/gravada pelo cast App\Casts\ListaPostgres.
        DB::statement("ALTER TABLE projetos ADD COLUMN devs_responsaveis varchar[] NOT NULL DEFAULT '{}'");
        DB::statement("ALTER TABLE projetos ADD CONSTRAINT projetos_status_valido
            CHECK (status IN ('nao_iniciado', 'em_andamento', 'concluido', 'nao_finalizado'))");
        DB::statement("ALTER TABLE projetos ADD CONSTRAINT projetos_finalidade_valida
            CHECK (finalidade IS NULL OR finalidade IN ('tcc', 'mestrado', 'pos_graduacao', 'uso_interno', 'outro'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('projetos');
    }
};
