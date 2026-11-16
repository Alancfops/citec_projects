<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Projeto transferido de semestre: de qual quadro veio e quando.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->foreignId('quadro_origem_id')->nullable()->constrained('quadros');
            $table->timestamp('transferido_em')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('quadro_origem_id');
            $table->dropColumn('transferido_em');
        });
    }
};
