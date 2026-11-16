<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Dados do formulário de registro de software do NIT (um por projeto). Os autores guardam só nome,
// qualificação e se são devs do projeto: CPF, e-mail e telefone não entram.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registros_software', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projeto_id')->unique()->constrained('projetos')->cascadeOnDelete();
            // O .docx enviado, guardado como anexo do projeto; removido à mão da lista, fica null.
            $table->foreignId('anexo_id')->nullable()->constrained('anexos')->nullOnDelete();
            // Tudo text: o leitor corta em 5000 caracteres, e varchar(255) derrubaria a confirmação.
            $table->text('nome_software')->nullable();
            $table->text('resumo')->nullable();
            $table->text('campo_atuacao')->nullable();
            $table->text('tipo_programa')->nullable();
            $table->date('data_criacao')->nullable();
            $table->date('data_publicacao')->nullable();
            $table->text('linguagem')->nullable();
            $table->text('hash')->nullable();
            $table->text('versao_hash')->nullable();
            $table->jsonb('autores')->default('[]');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_software');
    }
};
