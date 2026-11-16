<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Matrículas e usuários CESMAC com acesso ao projeto (aluno desenvolvedor e professora cliente). Lista como
// devs_responsaveis; o índice GIN atende o "logins_cesmac @> ARRAY[login]" do escopo dos perfis ligados a projetos.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE projetos ADD COLUMN logins_cesmac varchar(60)[] NOT NULL DEFAULT '{}'");
        DB::statement('CREATE INDEX projetos_logins_cesmac_index ON projetos USING gin (logins_cesmac)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX projetos_logins_cesmac_index');
        DB::statement('ALTER TABLE projetos DROP COLUMN logins_cesmac');
    }
};
