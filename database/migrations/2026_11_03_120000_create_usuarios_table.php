<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Contas de acesso (03/11/2026). O email acadêmico é o login (único, sem diferença de maiúsculas). A
// senha temporária vence e obriga a troca no primeiro acesso; o código de "esqueci a senha" fica
// guardado só como hash, com vencimento e contagem de tentativas erradas.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120);
            $table->string('email', 160);
            $table->string('password');
            $table->string('perfil', 40);
            $table->jsonb('permissoes')->nullable(); // só no perfil "personalizado"
            $table->boolean('ativo')->default(true);
            $table->boolean('trocar_senha')->default(true);
            $table->timestamp('senha_temporaria_expira_em')->nullable();
            $table->string('codigo_hash')->nullable();
            $table->timestamp('codigo_expira_em')->nullable();
            $table->unsignedSmallInteger('codigo_tentativas')->default(0);
            $table->timestamp('ultimo_acesso_em')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX usuarios_email_unico ON usuarios (lower(email))');
        DB::statement("ALTER TABLE usuarios ADD CONSTRAINT usuarios_perfil_preenchido CHECK (perfil <> '')");
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};
