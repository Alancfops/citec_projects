<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// "Entrar com a conta CESMAC" (10/11/2026): o SSO devolve um texto só, que é o usuário (professores) ou a
// matrícula (alunos). A CITEC preenche um ou os dois na conta; o modelo grava em minúsculas e sem espaços.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('usuario_cesmac', 60)->nullable()->unique();
            $table->string('matricula', 60)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropUnique(['usuario_cesmac']);
            $table->dropUnique(['matricula']);
            $table->dropColumn(['usuario_cesmac', 'matricula']);
        });
    }
};
