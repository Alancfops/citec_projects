<?php

namespace Tests\Feature;

use App\Mail\SenhaTemporaria;
use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// Primeira conta no servidor (não há db:seed em produção): `php artisan usuarios:criar-citec email "Nome"`
// cria uma conta CITEC e manda a senha temporária por email, como pela tela.
class ComandoContaCitecTest extends TestCase
{
    public function test_cria_conta_citec_e_manda_a_senha(): void
    {
        Mail::fake();
        Usuario::where('perfil', 'citec')->delete(); // servidor novo: ainda sem a conta CITEC

        $this->artisan('usuarios:criar-citec', ['email' => 'Coordenacao.Citec@cesmac.edu.br', 'nome' => 'Coordenação CITEC'])
            ->expectsOutputToContain('coordenacao.citec@cesmac.edu.br')
            ->assertSuccessful();

        $conta = Usuario::porEmail('coordenacao.citec@cesmac.edu.br');
        $this->assertSame(['Coordenação CITEC', 'citec', true], [$conta->nome, $conta->perfil, $conta->trocar_senha]);
        Mail::assertSent(SenhaTemporaria::class);
    }

    // A conta CITEC é externa (16/12/2026: roboticacesmac@gmail.com): entra por email e senha, não pelo SSO.
    public function test_aceita_email_de_fora_do_dominio_academico_como_conta_externa(): void
    {
        Mail::fake();
        Usuario::where('perfil', 'citec')->delete();

        $this->artisan('usuarios:criar-citec', ['email' => 'RoboticaCesmac@gmail.com', 'nome' => 'Robótica CESMAC'])
            ->assertSuccessful();

        $conta = Usuario::porEmail('roboticacesmac@gmail.com');
        $this->assertSame(['citec', null, true, true], [$conta->perfil, $conta->login_cesmac, $conta->usaSenha(), $conta->trocar_senha]);
        Mail::assertSent(SenhaTemporaria::class);
    }

    public function test_recusa_email_invalido_ou_que_ja_existe(): void
    {
        Mail::fake();
        Usuario::where('perfil', 'citec')->update(['email' => 'citec@cesmac.edu.br', 'perfil' => 'gestor']);

        $this->artisan('usuarios:criar-citec', ['email' => 'nao-e-um-email', 'nome' => 'Alguém'])
            ->expectsOutputToContain('email válido')->assertFailed();
        $this->artisan('usuarios:criar-citec', ['email' => 'CITEC@cesmac.edu.br', 'nome' => 'Repetida'])
            ->expectsOutputToContain('Já existe uma conta com esse email')->assertFailed();
        $this->assertSame(0, Usuario::where('perfil', 'citec')->count());
        Mail::assertNothingSent();
    }

    // --senha: a senha é digitada no terminal (duas vezes) e a conta já nasce com ela, sem senha temporária
    // nem email (16/12/2026).
    public function test_com_senha_cria_a_conta_com_a_senha_digitada_sem_mandar_email(): void
    {
        Mail::fake();
        Usuario::where('perfil', 'citec')->delete();

        $this->artisan('usuarios:criar-citec', ['email' => 'roboticacesmac@gmail.com', 'nome' => 'Robótica CESMAC', '--senha' => true])
            ->expectsQuestion('Senha da conta', 'Robo1234')
            ->expectsQuestion('Repita a senha', 'Robo1234')
            ->assertSuccessful();

        $conta = Usuario::porEmail('roboticacesmac@gmail.com');
        $this->assertTrue(Hash::check('Robo1234', $conta->password));
        $this->assertFalse($conta->trocar_senha);
        $this->assertFalse($conta->precisaTrocarSenha());
        $this->assertNull($conta->senha_temporaria_expira_em);
        Mail::assertNothingSent();
    }

    public function test_com_senha_recusa_senhas_diferentes(): void
    {
        Mail::fake();
        Usuario::where('perfil', 'citec')->delete();

        $this->artisan('usuarios:criar-citec', ['email' => 'roboticacesmac@gmail.com', 'nome' => 'Robótica', '--senha' => true])
            ->expectsQuestion('Senha da conta', 'Robo1234')
            ->expectsQuestion('Repita a senha', 'Robo4321')
            ->expectsOutputToContain('não estão iguais')
            ->assertFailed();

        $this->assertNull(Usuario::porEmail('roboticacesmac@gmail.com'));
        Mail::assertNothingSent();
    }

    public function test_com_senha_recusa_senha_fora_do_formato(): void
    {
        Mail::fake();
        Usuario::where('perfil', 'citec')->delete();

        $this->artisan('usuarios:criar-citec', ['email' => 'roboticacesmac@gmail.com', 'nome' => 'Robótica', '--senha' => true])
            ->expectsQuestion('Senha da conta', 'robo12')
            ->expectsQuestion('Repita a senha', 'robo12')
            ->expectsOutputToContain('A senha precisa ter pelo menos 8 caracteres')
            ->assertFailed();

        $this->assertNull(Usuario::porEmail('roboticacesmac@gmail.com'));
        Mail::assertNothingSent();
    }

    // Uma conta CITEC só (16/12/2026): com ela já criada, o comando não cria outra.
    public function test_recusa_segunda_conta_citec(): void
    {
        Mail::fake();

        $this->artisan('usuarios:criar-citec', ['email' => 'outra.citec@cesmac.edu.br', 'nome' => 'Outra'])
            ->expectsOutputToContain('Já existe a conta CITEC')->assertFailed();
        $this->assertNull(Usuario::porEmail('outra.citec@cesmac.edu.br'));
        Mail::assertNothingSent();
    }
}
