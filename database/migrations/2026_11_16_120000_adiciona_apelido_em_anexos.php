<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Apelido do arquivo anexado (16/11/2026): o nome que aparece na lista, no lugar de um nome de arquivo
// comprido. O "nome" continua sendo o original (download e extensão). Link não usa: o nome dele já é livre.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anexos', function (Blueprint $table) {
            $table->string('apelido')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('anexos', function (Blueprint $table) {
            $table->dropColumn('apelido');
        });
    }
};
