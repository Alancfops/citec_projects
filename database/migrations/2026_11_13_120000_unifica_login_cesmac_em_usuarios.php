<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Login acadêmico (13/11/2026): o SSO devolve um texto só (usuário CESMAC ou matrícula), então a conta tem
// um campo só. Com ele, a conta é acadêmica (entra pelo SSO); sem ele, é externa (email e senha). Quem tinha
// os dois fica com o usuário CESMAC; a CITEC fica sempre externa.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('login_cesmac', 60)->nullable()->unique();
        });
        // A conta da CITEC não existe no SSO: fica externa (email e senha), senão ela perderia o login com senha.
        DB::statement("UPDATE usuarios SET login_cesmac = COALESCE(usuario_cesmac, matricula) WHERE perfil <> 'citec'");
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropUnique(['usuario_cesmac']);
            $table->dropUnique(['matricula']);
            $table->dropColumn(['usuario_cesmac', 'matricula']);
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('usuario_cesmac', 60)->nullable()->unique();
            $table->string('matricula', 60)->nullable()->unique();
        });
        DB::statement('UPDATE usuarios SET usuario_cesmac = login_cesmac');
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropUnique(['login_cesmac']);
            $table->dropColumn('login_cesmac');
        });
    }
};
