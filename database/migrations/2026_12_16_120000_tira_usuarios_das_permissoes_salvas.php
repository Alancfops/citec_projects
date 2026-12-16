<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Gerenciar usuários é só do perfil CITEC desde 16/12/2026: a chave "usuarios" sai das contas Personalizado
// que a tinham gravada (o Gate já a ignora; aqui ela some do banco também). Sem volta: não se sabe quem a tinha.
return new class extends Migration
{
    public function up(): void
    {
        $contas = DB::table('usuarios')->where('perfil', 'personalizado')
            ->whereJsonContains('permissoes', 'usuarios')->get(['id', 'permissoes']);

        foreach ($contas as $conta) {
            $permissoes = array_values(array_diff(json_decode($conta->permissoes, true), ['usuarios']));
            DB::table('usuarios')->where('id', $conta->id)->update(['permissoes' => json_encode($permissoes)]);
        }
    }

    public function down(): void
    {
        // Nada a desfazer: a permissão não existe mais no catálogo.
    }
};
