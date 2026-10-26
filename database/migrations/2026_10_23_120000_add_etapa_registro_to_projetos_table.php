<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Etapa do registro de software (ver Projeto::ETAPAS_REGISTRO). Vazia = ainda na primeira: o projeto
// concluído entra no registro sem precisar gravar nada.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->string('etapa_registro')->nullable();
        });

        DB::statement("ALTER TABLE projetos ADD CONSTRAINT projetos_etapa_registro_valida
            CHECK (etapa_registro IS NULL OR etapa_registro IN ('documentacao', 'autorizacoes', 'pedido', 'analise', 'registrado'))");
    }

    public function down(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->dropColumn('etapa_registro');
        });
    }
};
