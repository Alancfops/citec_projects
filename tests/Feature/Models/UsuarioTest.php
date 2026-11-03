<?php

namespace Tests\Feature\Models;

use App\Mail\CodigoRecuperacao;
use App\Mail\SenhaTemporaria;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// Contas de acesso (03/11/2026): só a CITEC cadastra, pelo email acadêmico; a senha temporária vai por
// email e no primeiro acesso a pessoa cria a própria. "Esqueci a senha" manda um código de 6 números.
class UsuarioTest extends TestCase
{
    private function novo(array $dados = []): Usuario
    {
        return Usuario::criarComSenhaTemporaria(['nome' => 'Bruno Alves', 'email' => 'bruno.alves@cesmac.edu.br', 'perfil' => 'design', ...$dados]);
    }

    public function test_criar_manda_senha_temporaria_por_email_e_exige_troca(): void
    {
        Mail::fake();

        $usuario = $this->novo(['email' => '  Bruno.Alves@CESMAC.edu.br ']);

        $this->assertSame('bruno.alves@cesmac.edu.br', $usuario->email);
        $this->assertTrue($usuario->trocar_senha);
        $this->assertTrue($usuario->ativo);
        $this->assertTrue(Carbon::now()->addDays(Usuario::DIAS_SENHA_TEMPORARIA)->equalTo($usuario->senha_temporaria_expira_em));

        Mail::assertSent(SenhaTemporaria::class, function (SenhaTemporaria $email) use ($usuario) {
            $this->assertTrue($email->hasTo('bruno.alves@cesmac.edu.br'));
            $this->assertSame(10, strlen($email->senha));
            $this->assertTrue(Hash::check($email->senha, $usuario->fresh()->password));

            return true;
        });
    }

    public function test_email_e_unico_sem_diferenca_de_maiusculas(): void
    {
        Mail::fake();
        $this->novo();

        $this->expectException(QueryException::class);
        Usuario::forceCreate(['nome' => 'Outro', 'email' => 'BRUNO.alves@cesmac.edu.br', 'perfil' => 'design', 'password' => 'x']);
    }

    public function test_so_aceita_email_academico(): void
    {
        $this->assertTrue(Usuario::emailAcademico('ana@cesmac.edu.br'));
        $this->assertTrue(Usuario::emailAcademico('ANA@CESMAC.EDU.BR'));
        $this->assertFalse(Usuario::emailAcademico('ana@gmail.com'));
        $this->assertFalse(Usuario::emailAcademico('ana@cesmac.edu.br.exemplo.com'));
    }

    public function test_senha_temporaria_vence(): void
    {
        Mail::fake();
        $usuario = $this->novo();
        $this->assertFalse($usuario->senhaTemporariaVencida());

        Carbon::setTestNow(Carbon::now()->addDays(Usuario::DIAS_SENHA_TEMPORARIA)->addMinute());
        $this->assertTrue($usuario->senhaTemporariaVencida());
    }

    public function test_definir_senha_tira_a_troca_obrigatoria_e_o_vencimento(): void
    {
        Mail::fake();
        $usuario = $this->novo();

        $usuario->definirSenha('minha-senha-nova');

        $usuario->refresh();
        $this->assertFalse($usuario->trocar_senha);
        $this->assertNull($usuario->senha_temporaria_expira_em);
        $this->assertFalse($usuario->senhaTemporariaVencida());
        $this->assertTrue(Hash::check('minha-senha-nova', $usuario->password));
    }

    public function test_codigo_de_recuperacao_vai_por_email_e_vale_15_minutos(): void
    {
        Mail::fake();
        $usuario = $this->novo();

        $usuario->enviarCodigoRecuperacao();

        $codigo = null;
        Mail::assertSent(CodigoRecuperacao::class, function (CodigoRecuperacao $email) use (&$codigo) {
            $codigo = $email->codigo;

            return $email->hasTo('bruno.alves@cesmac.edu.br');
        });
        $this->assertMatchesRegularExpression('/^\d{6}$/', $codigo);
        $this->assertTrue($usuario->conferirCodigo($codigo));

        Carbon::setTestNow(Carbon::now()->addMinutes(Usuario::MINUTOS_CODIGO)->addSecond());
        $this->assertFalse($usuario->fresh()->conferirCodigo($codigo));
    }

    public function test_codigo_errado_conta_tentativa_e_depois_do_limite_nem_o_certo_vale(): void
    {
        Mail::fake();
        $usuario = $this->novo();
        $usuario->enviarCodigoRecuperacao();
        $codigo = Mail::sent(CodigoRecuperacao::class)->first()->codigo;
        $errado = $codigo === '000000' ? '111111' : '000000';

        foreach (range(1, Usuario::TENTATIVAS_CODIGO) as $vez) {
            $this->assertFalse($usuario->fresh()->conferirCodigo($errado));
        }

        $this->assertFalse($usuario->fresh()->conferirCodigo($codigo));
    }

    public function test_redefinir_com_codigo_troca_a_senha_e_gasta_o_codigo(): void
    {
        Mail::fake();
        $usuario = $this->novo();
        $usuario->enviarCodigoRecuperacao();
        $codigo = Mail::sent(CodigoRecuperacao::class)->first()->codigo;

        $this->assertTrue($usuario->fresh()->redefinirSenhaComCodigo($codigo, 'outra-senha-boa'));

        $usuario->refresh();
        $this->assertTrue(Hash::check('outra-senha-boa', $usuario->password));
        $this->assertFalse($usuario->trocar_senha);
        $this->assertFalse($usuario->conferirCodigo($codigo), 'o código só serve uma vez');
        $this->assertFalse($usuario->redefinirSenhaComCodigo('123456', 'qualquer-coisa'));
    }

    public function test_pedir_outro_codigo_invalida_o_anterior(): void
    {
        Mail::fake();
        $usuario = $this->novo();
        $usuario->enviarCodigoRecuperacao();
        $primeiro = Mail::sent(CodigoRecuperacao::class)->first()->codigo;
        $usuario->enviarCodigoRecuperacao();
        $segundo = Mail::sent(CodigoRecuperacao::class)->last()->codigo;

        $this->assertTrue($usuario->fresh()->conferirCodigo($segundo));
        if ($primeiro !== $segundo) {
            $this->assertFalse($usuario->fresh()->conferirCodigo($primeiro));
        }
    }

    public function test_quem_gerencia_usuarios(): void
    {
        $this->assertTrue(new Usuario(['perfil' => 'citec'])->podeGerenciarUsuarios());
        $this->assertFalse(new Usuario(['perfil' => 'design'])->podeGerenciarUsuarios());
        $this->assertTrue(new Usuario(['perfil' => 'personalizado', 'permissoes' => ['usuarios']])->podeGerenciarUsuarios());
        $this->assertFalse(new Usuario(['perfil' => 'personalizado', 'permissoes' => ['ver_quadro']])->podeGerenciarUsuarios());
    }

    public function test_dados_de_exemplo_tem_a_conta_da_citec_pronta_para_entrar(): void
    {
        $citec = Usuario::where('email', 'citec@cesmac.edu.br')->firstOrFail();

        $this->assertSame('citec', $citec->perfil);
        $this->assertFalse($citec->trocar_senha);
        $this->assertTrue(Hash::check(Usuario::SENHA_EXEMPLO, $citec->password));
    }
}
