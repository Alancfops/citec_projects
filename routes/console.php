<?php

use App\Models\Usuario;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Primeira conta da CITEC no servidor (lá não roda db:seed). Ver docs/deploy.md.
Artisan::command('usuarios:criar-citec {email : Email acadêmico} {nome : Nome que aparece no sistema}', function (string $email, string $nome) {
    if (! Usuario::emailAcademico($email)) {
        $this->error('Use um email acadêmico (@'.Usuario::DOMINIO.').');

        return 1;
    }
    if (Usuario::porEmail($email)) {
        $this->error('Já existe uma conta com esse email.');

        return 1;
    }

    $conta = Usuario::criarComSenhaTemporaria(['nome' => trim($nome), 'email' => $email, 'perfil' => 'citec']);
    $this->info("Conta CITEC criada. A senha temporária foi enviada para {$conta->email}.");

    return 0;
})->purpose('Cria uma conta com perfil CITEC e manda a senha temporária por email');
