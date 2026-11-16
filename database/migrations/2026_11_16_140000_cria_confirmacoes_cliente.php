<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Confirmações do cliente no projeto (16/11/2026): protótipo validado e liberado para apresentação. Uma de
// cada tipo por projeto; o autor fica gravado como texto, para manter o nome se a conta for apagada.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('confirmacoes_cliente', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $table->string('tipo');
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('autor');
            $table->timestamps();
            $table->unique(['projeto_id', 'tipo']);
        });
        DB::statement("ALTER TABLE confirmacoes_cliente ADD CONSTRAINT confirmacoes_cliente_tipo_valido CHECK (tipo IN ('prototipo', 'apresentacao'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('confirmacoes_cliente');
    }
};
