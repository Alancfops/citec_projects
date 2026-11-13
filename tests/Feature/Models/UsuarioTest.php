<?php

namespace Tests\Feature\Models;

use App\Mail\CodigoRecuperacao;
use App\Mail\SenhaTemporaria;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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

    // --- Login com a conta CESMAC (SSO) ---

    public function test_usuario_cesmac_e_matricula_sao_gravados_normalizados_e_vazio_vira_nulo(): void
    {
        $ana = Usuario::porEmail('ana.souza@cesmac.edu.br');
        $ana->update(['usuario_cesmac' => '  Ana.Souza ', 'matricula' => ' 20261234 ']);
        $this->assertSame(['ana.souza', '20261234'], [$ana->fresh()->usuario_cesmac, $ana->fresh()->matricula]);

        $ana->update(['usuario_cesmac' => '   ', 'matricula' => '']);
        $this->assertSame([null, null], [$ana->fresh()->usuario_cesmac, $ana->fresh()->matricula]);
    }

    public function test_por_login_cesmac_acha_pelo_usuario_ou_pela_matricula(): void
    {
        $ana = Usuario::porEmail('ana.souza@cesmac.edu.br');
        $ana->update(['usuario_cesmac' => 'ana.souza', 'matricula' => '20261234']);

        $this->assertTrue($ana->is(Usuario::porLoginCesmac(' ANA.Souza ')));
        $this->assertTrue($ana->is(Usuario::porLoginCesmac('20261234')));
        $this->assertNull(Usuario::porLoginCesmac('outra.pessoa'));
        $this->assertNull(Usuario::porLoginCesmac(''));
        $this->assertNull(Usuario::porLoginCesmac(null));
    }

    // Se o mesmo texto ficasse no usuário de uma conta e na matrícula de outra, não dá para saber quem é.
    public function test_por_login_cesmac_nao_escolhe_entre_duas_contas(): void
    {
        Usuario::porEmail('ana.souza@cesmac.edu.br')->update(['usuario_cesmac' => '20261234']);
        Usuario::porEmail('lucas.pereira@cesmac.edu.br')->update(['matricula' => '20261234']);

        $this->assertNull(Usuario::porLoginCesmac('20261234'));
    }

    public function test_banco_nao_aceita_usuario_cesmac_ou_matricula_repetidos(): void
    {
        Usuario::porEmail('ana.souza@cesmac.edu.br')->update(['usuario_cesmac' => 'ana.souza', 'matricula' => '20261234']);

        foreach (['usuario_cesmac' => 'ana.souza', 'matricula' => '20261234'] as $coluna => $valor) {
            try {
                DB::transaction(fn () => Usuario::porEmail('lucas.pereira@cesmac.edu.br')->update([$coluna => $valor]));
                $this->fail("{$coluna} repetido foi aceito");
            } catch (QueryException $erro) {
                $this->assertSame('23505', $erro->getCode(), 'violação de unicidade');
            }
        }
    }

    // --- Só a CITEC entra com email e senha; as outras contas entram pelo SSO (10/11/2026) ---

    public function test_so_a_conta_citec_usa_senha(): void
    {
        $this->assertTrue(Usuario::porEmail('citec@cesmac.edu.br')->usaSenha());
        $this->assertFalse(Usuario::porEmail('ana.souza@cesmac.edu.br')->usaSenha());
    }

    public function test_conta_com_senha_por_email_so_acha_a_da_citec(): void
    {
        $this->assertSame('citec', Usuario::contaComSenhaPorEmail(' CITEC@cesmac.edu.br ')->perfil);
        $this->assertNull(Usuario::contaComSenhaPorEmail('ana.souza@cesmac.edu.br'));
        $this->assertNull(Usuario::contaComSenhaPorEmail('ninguem@cesmac.edu.br'));
    }

    public function test_so_conta_que_usa_senha_precisa_trocar_a_temporaria(): void
    {
        $ana = Usuario::porEmail('ana.souza@cesmac.edu.br')->forceFill(['trocar_senha' => true]);
        $citec = Usuario::porEmail('citec@cesmac.edu.br')->forceFill(['trocar_senha' => true]);

        $this->assertFalse($ana->precisaTrocarSenha());
        $this->assertTrue($citec->precisaTrocarSenha());
    }

    public function test_criar_conta_fora_da_citec_nao_tem_senha_nem_manda_email(): void
    {
        Mail::fake();

        $bruno = Usuario::criar(['nome' => 'Bruno Alves', 'email' => '', 'perfil' => 'design', 'usuario_cesmac' => 'bruno.alves']);
        $carla = Usuario::criar(['nome' => 'Carla Dias', 'perfil' => 'design', 'matricula' => '20265555']);

        $this->assertSame([null, null, false, null], [$bruno->fresh()->email, $bruno->fresh()->password, $bruno->fresh()->trocar_senha, $bruno->fresh()->senha_temporaria_expira_em]);
        $this->assertNull($carla->fresh()->email, 'várias contas sem email convivem com o email único');
        Mail::assertNothingSent();
    }

    public function test_criar_conta_da_citec_manda_senha_temporaria(): void
    {
        Mail::fake();

        $nova = Usuario::criar(['nome' => 'Outra CITEC', 'email' => 'outra.citec@cesmac.edu.br', 'perfil' => 'citec']);

        $this->assertTrue($nova->trocar_senha);
        Mail::assertSent(SenhaTemporaria::class, fn ($email) => $email->hasTo('outra.citec@cesmac.edu.br') && Hash::check($email->senha, $nova->fresh()->password));
    }

    public function test_passar_para_a_citec_manda_senha_temporaria(): void
    {
        Mail::fake();
        $julia = Usuario::porEmail('julia.ramos@cesmac.edu.br');

        $this->assertTrue($julia->atualizar(['perfil' => 'citec']));

        $julia = $julia->fresh();
        $this->assertSame(['citec', true], [$julia->perfil, $julia->trocar_senha]);
        $this->assertTrue(Carbon::now()->addDays(Usuario::DIAS_SENHA_TEMPORARIA)->equalTo($julia->senha_temporaria_expira_em));
        Mail::assertSent(SenhaTemporaria::class, fn ($email) => $email->hasTo('julia.ramos@cesmac.edu.br') && Hash::check($email->senha, $julia->password));
    }

    public function test_passar_para_a_citec_sem_conseguir_mandar_o_email_nao_muda_nada(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('servidor de email fora'));
        $julia = Usuario::porEmail('julia.ramos@cesmac.edu.br');

        try {
            $julia->atualizar(['perfil' => 'citec', 'nome' => 'Júlia R.']);
            $this->fail('a falha do email devia subir');
        } catch (\RuntimeException) {
        }

        $this->assertSame(['design', 'Júlia Ramos'], [$julia->fresh()->perfil, $julia->fresh()->nome]);
    }

    public function test_sair_da_citec_apaga_a_senha(): void
    {
        Mail::fake();
        $outra = Usuario::criar(['nome' => 'Outra CITEC', 'email' => 'outra.citec@cesmac.edu.br', 'perfil' => 'citec']);
        $outra->enviarCodigoRecuperacao();

        $this->assertFalse($outra->atualizar(['perfil' => 'design', 'usuario_cesmac' => 'outra.citec']));

        $outra = $outra->fresh();
        $this->assertSame(['design', null, false, null, null], [$outra->perfil, $outra->password, $outra->trocar_senha, $outra->senha_temporaria_expira_em, $outra->codigo_hash]);
    }

    public function test_atualizar_sem_mudar_de_lado_nao_mexe_na_senha(): void
    {
        Mail::fake();
        $citec = Usuario::porEmail('citec@cesmac.edu.br');
        $senhaAntes = $citec->password;

        $this->assertFalse($citec->atualizar(['nome' => 'Equipe CITEC (CESMAC)']));

        $this->assertSame($senhaAntes, $citec->fresh()->password);
        Mail::assertNothingSent();
    }
}
