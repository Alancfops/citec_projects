<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Cada projeto tem as 5 etapas fixas (ver Etapa::NOMES), cada uma com o próprio estado.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etapas', function (Blueprint $table) {
            $table->id();
            // Etapa não existe sem o projeto: apagar o projeto apaga as etapas.
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->string('nome');
            $table->string('estado')->default('pendente');
            $table->timestamps();

            $table->unique(['projeto_id', 'nome']);
        });

        DB::statement("ALTER TABLE etapas ADD CONSTRAINT etapas_nome_valido
            CHECK (nome IN ('requisitos', 'design', 'desenvolvimento', 'validacao', 'publicacao'))");
        DB::statement("ALTER TABLE etapas ADD CONSTRAINT etapas_estado_valido
            CHECK (estado IN ('pendente', 'em_andamento', 'em_revisao', 'concluida'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('etapas');
    }
};
