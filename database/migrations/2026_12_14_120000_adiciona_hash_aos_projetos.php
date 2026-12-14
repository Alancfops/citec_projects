<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Hash do projeto (14/12/2026): texto livre gravado quando o projeto conclui, para consulta interna e para o
// balanço de quais projetos já geraram hash. Nulo = sem hash.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->text('hash')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->dropColumn('hash');
        });
    }
};
