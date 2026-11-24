<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Fotos do Hub de Aplicativos (logo e prints das telas), separadas dos anexos: estas são públicas pela API.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fotos_hub', function (Blueprint $table) {
            $table->id();
            // Os arquivos saem junto pelo Projeto::deleting; as linhas, pela cascata.
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->string('caminho');
            $table->unsignedBigInteger('tamanho');
            $table->boolean('logo')->default(false);
            $table->timestamps();

            $table->index('projeto_id');
        });

        // No máximo uma logo por projeto.
        DB::statement('CREATE UNIQUE INDEX fotos_hub_uma_logo_por_projeto ON fotos_hub (projeto_id) WHERE logo');
    }

    public function down(): void
    {
        Schema::dropIfExists('fotos_hub');
    }
};
