<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Recado ganha a conta de quem escreveu (16/11/2026): é ela que remove o próprio recado. Equipe e autor
// continuam gravados como texto, para o recado manter o nome se a conta for apagada. Os recados antigos
// (e os que vêm da planilha) ficam sem conta, como da "Equipe CITEC".
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recados', function (Blueprint $table) {
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('recados', function (Blueprint $table) {
            $table->dropConstrainedForeignId('usuario_id');
        });
    }
};
