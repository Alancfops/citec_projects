<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// "Mudar etapas" ganhou a lista das etapas (16/11/2026). Quem já tinha a permissão no Personalizado mexia
// em todas, e continua assim: recebe as cinco etapas.
return new class extends Migration
{
    private const ETAPAS = ['etapa_requisitos', 'etapa_design', 'etapa_desenvolvimento', 'etapa_validacao', 'etapa_publicacao'];

    public function up(): void
    {
        DB::update("UPDATE usuarios SET permissoes = permissoes || ?::jsonb WHERE perfil = 'personalizado' AND permissoes @> ?::jsonb",
            [json_encode(self::ETAPAS), json_encode(['mudar_etapas'])]);
    }

    public function down(): void
    {
        DB::update("UPDATE usuarios SET permissoes = permissoes - ?::text[] WHERE perfil = 'personalizado'",
            ['{'.implode(',', self::ETAPAS).'}']);
    }
};
