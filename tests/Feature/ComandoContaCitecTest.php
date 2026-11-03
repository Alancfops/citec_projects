<?php

namespace Tests\Feature;

use App\Mail\SenhaTemporaria;
use App\Models\Usuario;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// Primeira conta no servidor (não há db:seed em produção): `php artisan usuarios:criar-citec email "Nome"`
// cria uma conta CITEC e manda a senha temporária por email, como pela tela.
class ComandoContaCitecTest extends TestCase
{
    public function test_cria_conta_citec_e_manda_a_senha(): void
    {
        Mail::fake();

        $this->artisan('usuarios:criar-citec', ['email' => 'Coordenacao.Citec@cesmac.edu.br', 'nome' => 'Coordenação CITEC'])
            ->expectsOutputToContain('coordenacao.citec@cesmac.edu.br')
            ->assertSuccessful();

        $conta = Usuario::porEmail('coordenacao.citec@cesmac.edu.br');
        $this->assertSame(['Coordenação CITEC', 'citec', true], [$conta->nome, $conta->perfil, $conta->trocar_senha]);
        Mail::assertSent(SenhaTemporaria::class);
    }

    public function test_recusa_email_que_nao_e_academico_ou_que_ja_existe(): void
    {
        Mail::fake();

        $this->artisan('usuarios:criar-citec', ['email' => 'alguem@gmail.com', 'nome' => 'Alguém'])->assertFailed();
        $this->artisan('usuarios:criar-citec', ['email' => 'citec@cesmac.edu.br', 'nome' => 'Repetida'])->assertFailed();
        Mail::assertNothingSent();
    }
}
