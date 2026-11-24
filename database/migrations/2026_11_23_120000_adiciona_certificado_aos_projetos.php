<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Certificado de registro do INPI (23/11/2026): um anexo comum do projeto, apontado por esta coluna.
// Remover o anexo deixa o projeto sem certificado (nullOnDelete).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->foreignId('certificado_anexo_id')->nullable()->constrained('anexos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('certificado_anexo_id');
        });
    }
};
