<?php

use App\Livewire\TrocarSenha;
use App\Models\Usuario;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Primeira conta da CITEC no servidor (lá não roda db:seed). Ver docs/deploy.md.
// A conta CITEC é externa (16/12/2026: um Gmail do setor): entra por email e senha, de qualquer domínio.
// Sem --senha, a senha temporária vai por email; com --senha, ela é digitada aqui e nenhum email sai.
Artisan::command('usuarios:criar-citec {email : Email da conta (de qualquer domínio)} {nome : Nome que aparece no sistema} {--senha : Digitar a senha aqui em vez de mandar a temporária por email}', function (string $email, string $nome) {
    $email = Usuario::normalizarEmail($email);
    if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:160']])->fails()) {
        $this->error('Use um email válido.');

        return 1;
    }
    // Uma conta CITEC só, a do setor (16/12/2026).
    if ($existente = Usuario::where('perfil', 'citec')->first()) {
        $this->error("Já existe a conta CITEC ({$existente->email}). O sistema tem uma só.");

        return 1;
    }
    if (Usuario::porEmail($email)) {
        $this->error('Já existe uma conta com esse email.');

        return 1;
    }

    $dados = ['nome' => trim($nome), 'email' => $email, 'perfil' => 'citec'];
    if (! $this->option('senha')) {
        $conta = Usuario::criarComSenhaTemporaria($dados);
        $this->info("Conta CITEC criada. A senha temporária foi enviada para {$conta->email}.");

        return 0;
    }

    // As mesmas regras da troca de senha pela tela.
    $senha = (string) $this->secret('Senha da conta');
    $validacao = Validator::make(
        ['senha' => $senha, 'senha_confirmation' => (string) $this->secret('Repita a senha')],
        ...TrocarSenha::regras('senha'),
    );
    if ($validacao->fails()) {
        $this->error($validacao->errors()->first('senha'));

        return 1;
    }

    $conta = new Usuario($dados);
    $conta->definirSenha($senha);
    $this->info("Conta CITEC criada para {$conta->email}, já com a senha digitada.");

    return 0;
})->purpose('Cria a conta CITEC (externa); a senha vai por email ou, com --senha, é digitada no terminal');
