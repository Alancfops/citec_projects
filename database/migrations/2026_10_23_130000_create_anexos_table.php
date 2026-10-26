<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Anexos do projeto: arquivo guardado no servidor (caminho no disco "local") ou link (url).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anexos', function (Blueprint $table) {
            $table->id();
            // Anexo não existe sem o projeto (os arquivos saem junto pelo Projeto::deleting).
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->string('tipo');
            // Arquivo: o nome original. Link: um nome opcional (sem ele, mostra a url).
            $table->string('nome')->nullable();
            $table->string('caminho')->nullable();
            $table->unsignedBigInteger('tamanho')->nullable();
            $table->string('url', 2000)->nullable();
            $table->timestamps();

            $table->index('projeto_id');
        });

        DB::statement("ALTER TABLE anexos ADD CONSTRAINT anexos_tipo_valido CHECK (
            (tipo = 'arquivo' AND caminho IS NOT NULL AND nome IS NOT NULL AND url IS NULL)
            OR (tipo = 'link' AND url IS NOT NULL AND caminho IS NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('anexos');
    }
};
