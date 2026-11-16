<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Etapas reais do registro de software, passadas pelo setor em 29/10: as provisórias viram as novas na
// mesma posição (Registrado continua no fim).
return new class extends Migration
{
    private const NOVAS = [
        'documentacao' => 'envio_documentacao',
        'autorizacoes' => 'analise_documentacao',
        'pedido' => 'confirmacao_inpi',
        'analise' => 'analise_inpi',
    ];

    public function up(): void
    {
        $this->trocar(self::NOVAS, ['envio_documentacao', 'analise_documentacao', 'confirmacao_inpi', 'analise_inpi', 'registrado']);
    }

    public function down(): void
    {
        $this->trocar(array_flip(self::NOVAS), ['documentacao', 'autorizacoes', 'pedido', 'analise', 'registrado']);
    }

    private function trocar(array $de_para, array $validas): void
    {
        DB::statement('ALTER TABLE projetos DROP CONSTRAINT projetos_etapa_registro_valida');

        foreach ($de_para as $de => $para) {
            DB::table('projetos')->where('etapa_registro', $de)->update(['etapa_registro' => $para]);
        }

        $lista = implode(', ', array_map(fn ($etapa) => "'{$etapa}'", $validas));
        DB::statement("ALTER TABLE projetos ADD CONSTRAINT projetos_etapa_registro_valida
            CHECK (etapa_registro IS NULL OR etapa_registro IN ({$lista}))");
    }
};
