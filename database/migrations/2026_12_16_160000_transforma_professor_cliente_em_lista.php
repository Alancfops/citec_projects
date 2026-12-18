<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Professor/Cliente vira lista de nomes (como devs_responsaveis): o texto atual se separa só por vírgula,
// ponto e vírgula e quebra de linha ("Ana e Bia" continua um nome só), sem espaços nas pontas e sem vazios.
// Mesma regra de Projeto::professoresDoTexto: separador dentro de parênteses não separa ("Ana (coord., CITEC)").
return new class extends Migration
{
    public function up(): void
    {
        // Sem subconsulta (o USING não aceita): tira os brancos das pontas, separa engolindo os brancos em volta
        // do separador (que não esteja antes de um ")" sem "(" no meio, ou seja, dentro de parênteses) e
        // descarta os pedaços vazios.
        DB::statement("ALTER TABLE projetos ALTER COLUMN professor_cliente TYPE varchar[] USING array_remove(
            regexp_split_to_array(btrim(COALESCE(professor_cliente, ''), E' \\t\\r\\n'), '\\s*[,;\\r\\n]+(?![^(]*\\))\\s*'), '')");
        DB::statement("ALTER TABLE projetos ALTER COLUMN professor_cliente SET DEFAULT '{}'");
        DB::statement('ALTER TABLE projetos ALTER COLUMN professor_cliente SET NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE projetos ALTER COLUMN professor_cliente DROP NOT NULL');
        DB::statement('ALTER TABLE projetos ALTER COLUMN professor_cliente DROP DEFAULT');
        DB::statement("ALTER TABLE projetos ALTER COLUMN professor_cliente TYPE varchar(255) USING
            NULLIF(array_to_string(professor_cliente, ', '), '')");
    }
};
