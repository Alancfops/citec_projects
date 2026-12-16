<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Publicações (14/12/2026): como cada projeto concluído foi publicado (Android, iOS, Web) e em que pé está o
// registro no INPI. 1:1 com o projeto; a linha só nasce quando alguém salva algo (nulo = em branco).
return new class extends Migration
{
    private const SITUACOES = "('sim', 'nao', 'nao_publicavel', 'abandonado', 'suspenso', 'doado', 'aguardando_teste', 'recusado', 'incompativel')";

    public function up(): void
    {
        Schema::create('publicacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projeto_id')->unique()->constrained('projetos')->cascadeOnDelete();
            foreach (['android', 'ios', 'web'] as $plataforma) {
                $table->string($plataforma)->nullable();
                $table->string("{$plataforma}_motivo", 255)->nullable();
            }
            $table->string('registro')->nullable();
            $table->string('registro_numero', 50)->nullable();
            $table->timestamps();
        });

        foreach (['android', 'ios', 'web'] as $plataforma) {
            DB::statement("ALTER TABLE publicacoes ADD CONSTRAINT publicacoes_{$plataforma}_valida
                CHECK ({$plataforma} IS NULL OR {$plataforma} IN ".self::SITUACOES.')');
            DB::statement("ALTER TABLE publicacoes ADD CONSTRAINT publicacoes_{$plataforma}_motivo_so_com_problema
                CHECK ({$plataforma}_motivo IS NULL OR coalesce({$plataforma}, '') IN ('recusado', 'incompativel'))");
        }
        DB::statement("ALTER TABLE publicacoes ADD CONSTRAINT publicacoes_registro_valido
            CHECK (registro IS NULL OR registro IN ('solicitado', 'registrado', 'nao_registravel'))");
        DB::statement("ALTER TABLE publicacoes ADD CONSTRAINT publicacoes_numero_so_com_registrado
            CHECK (CASE WHEN registro = 'registrado' THEN registro_numero IS NOT NULL ELSE registro_numero IS NULL END)");
    }

    public function down(): void
    {
        Schema::dropIfExists('publicacoes');
    }
};
