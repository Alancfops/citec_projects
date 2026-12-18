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
        // Só a CITEC desde 16/12/2026: a chave "usuarios" gravada num Personalizado não vale.
        $this->assertFalse(new Usuario(['perfil' => 'personalizado', 'permissoes' => ['usuarios']])->podeGerenciarUsuarios());
        $this->assertFalse(new Usuario(['perfil' => 'personalizado', 'permissoes' => ['ver_quadro']])->podeGerenciarUsuarios());
    }

    public function test_dados_de_exemplo_tem_a_conta_da_citec_pronta_para_entrar(): void
    {
        $citec = Usuario::where('email', 'citec@cesmac.edu.br')->firstOrFail();

        $this->assertSame('citec', $citec->perfil);
        $this->assertFalse($citec->trocar_senha);
        $this->assertTrue(Hash::check(Usuario::SENHA_EXEMPLO, $citec->password));
    }

    // --- Login acadêmico (SSO): um campo só, "usuário CESMAC ou matrícula" (13/11/2026) ---

    public function test_login_cesmac_e_gravado_normalizado_e_vazio_vira_nulo(): void
    {
        $ana = Usuario::porEmail('ana.souza@cesmac.edu.br');
        $ana->update(['login_cesmac' => '  Ana.Souza ']);
        $this->assertSame('ana.souza', $ana->fresh()->login_cesmac);

        $ana->update(['login_cesmac' => '   ']);
        $this->assertNull($ana->fresh()->login_cesmac);
    }

    public function test_por_login_cesmac_acha_pelo_campo_unico(): void
    {
        $ana = Usuario::porEmail('ana.souza@cesmac.edu.br');
        $ana->update(['login_cesmac' => '20261234']);

        $this->assertTrue($ana->is(Usuario::porLoginCesmac(' 20261234 ')));
        $this->assertTrue(Usuario::porEmail('lucas.pereira@cesmac.edu.br')->is(Usuario::porLoginCesmac('LUCAS.Pereira')));
        $this->assertNull(Usuario::porLoginCesmac('outra.pessoa'));
        $this->assertNull(Usuario::porLoginCesmac(''));
        $this->assertNull(Usuario::porLoginCesmac(null));
    }

    // O login CESMAC costuma ser o e-mail institucional: "alan.farias@cesmac.edu.br" e "alan.farias" são o mesmo.
    public function test_email_cesmac_vira_so_o_login_antes_do_arroba(): void
    {
        $this->assertSame('alan.farias', Usuario::normalizarLoginCesmac(' Alan.Farias@CESMAC.edu.br '));
        $this->assertSame('alan.farias', Usuario::normalizarLoginCesmac('alan.farias'));

        $ana = Usuario::porEmail('ana.souza@cesmac.edu.br');
        $ana->update(['login_cesmac' => 'Ana.Souza@cesmac.edu.br']);
        $this->assertSame('ana.souza', $ana->fresh()->login_cesmac);
        $this->assertTrue($ana->is(Usuario::porLoginCesmac('ana.souza@Cesmac.edu.br')));
    }

    public function test_email_de_outro_dominio_continua_login_invalido(): void
    {
        foreach (['alan.farias@gmail.com', 'alan@cesmac.edu.br.evil.com', 'alan@aluno.cesmac.edu.br', '@cesmac.edu.br'] as $texto) {
            $login = Usuario::normalizarLoginCesmac($texto);
            $this->assertFalse($login !== null && Usuario::loginCesmacValido($login), $texto);
        }
    }

    public function test_banco_nao_aceita_login_cesmac_repetido(): void
    {
        try {
            DB::transaction(fn () => Usuario::porEmail('lucas.pereira@cesmac.edu.br')->update(['login_cesmac' => 'ana.souza']));
            $this->fail('login_cesmac repetido foi aceito');
        } catch (QueryException $erro) {
            $this->assertSame('23505', $erro->getCode(), 'violação de unicidade');
        }
    }

    // --- Acadêmica (com login CESMAC, entra pelo SSO) ou externa (email e senha: parceiros e a CITEC) ---

    public function test_conta_externa_usa_senha_e_academica_nao(): void
    {
        $this->assertTrue(Usuario::porEmail('citec@cesmac.edu.br')->usaSenha());
        $this->assertTrue(Usuario::porEmail('contato@parceiro.com.br')->usaSenha());
        $this->assertFalse(Usuario::porEmail('ana.souza@cesmac.edu.br')->usaSenha());
    }

    public function test_conta_com_senha_por_email_acha_as_externas(): void
    {
        $this->assertSame('citec', Usuario::contaComSenhaPorEmail(' CITEC@cesmac.edu.br ')->perfil);
        $this->assertSame('Parceiro Exemplo', Usuario::contaComSenhaPorEmail('Contato@Parceiro.com.br')->nome);
        $this->assertNull(Usuario::contaComSenhaPorEmail('ana.souza@cesmac.edu.br'));
        $this->assertNull(Usuario::contaComSenhaPorEmail('ninguem@cesmac.edu.br'));
    }

    public function test_so_conta_que_usa_senha_precisa_trocar_a_temporaria(): void
    {
        $ana = Usuario::porEmail('ana.souza@cesmac.edu.br')->forceFill(['trocar_senha' => true]);
        $parceiro = Usuario::porEmail('contato@parceiro.com.br')->forceFill(['trocar_senha' => true]);

        $this->assertFalse($ana->precisaTrocarSenha());
        $this->assertTrue($parceiro->precisaTrocarSenha());
    }

    public function test_criar_conta_academica_nao_tem_senha_nem_manda_email(): void
    {
        Mail::fake();

        $bruno = Usuario::criar(['nome' => 'Bruno Alves', 'email' => '', 'perfil' => 'design', 'login_cesmac' => 'bruno.alves']);
        $carla = Usuario::criar(['nome' => 'Carla Dias', 'perfil' => 'desenvolvedor', 'login_cesmac' => '20265555']);

        $this->assertSame([null, null, false, null], [$bruno->fresh()->email, $bruno->fresh()->password, $bruno->fresh()->trocar_senha, $bruno->fresh()->senha_temporaria_expira_em]);
        $this->assertNull($carla->fresh()->email, 'várias contas sem email convivem com o email único');
        Mail::assertNothingSent();
    }

    public function test_criar_conta_externa_de_qualquer_dominio_manda_senha_temporaria(): void
    {
        Mail::fake();

        $nova = Usuario::criar(['nome' => 'Parceira', 'email' => 'parceira@gmail.com', 'perfil' => 'professora']);

        $this->assertTrue($nova->trocar_senha);
        Mail::assertSent(SenhaTemporaria::class, fn ($email) => $email->hasTo('parceira@gmail.com') && Hash::check($email->senha, $nova->fresh()->password));
    }

    public function test_passar_de_academica_para_externa_manda_senha_temporaria(): void
    {
        Mail::fake();
        $julia = Usuario::porEmail('julia.ramos@cesmac.edu.br');

        $this->assertTrue($julia->atualizar(['login_cesmac' => null]));

        $julia = $julia->fresh();
        $this->assertSame([null, true], [$julia->login_cesmac, $julia->trocar_senha]);
        $this->assertTrue(Carbon::now()->addDays(Usuario::DIAS_SENHA_TEMPORARIA)->equalTo($julia->senha_temporaria_expira_em));
        Mail::assertSent(SenhaTemporaria::class, fn ($email) => $email->hasTo('julia.ramos@cesmac.edu.br') && Hash::check($email->senha, $julia->password));
    }

    public function test_passar_para_externa_sem_conseguir_mandar_o_email_nao_muda_nada(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('servidor de email fora'));
        $julia = Usuario::porEmail('julia.ramos@cesmac.edu.br');

        try {
            $julia->atualizar(['login_cesmac' => null, 'nome' => 'Júlia R.']);
            $this->fail('a falha do email devia subir');
        } catch (\RuntimeException) {
        }

        $this->assertSame(['julia.ramos', 'Júlia Ramos'], [$julia->fresh()->login_cesmac, $julia->fresh()->nome]);
    }

    public function test_passar_de_externa_para_academica_apaga_a_senha(): void
    {
        Mail::fake();
        $outra = Usuario::criar(['nome' => 'Outra', 'email' => 'outra@parceiro.com.br', 'perfil' => 'design']);
        $outra->enviarCodigoRecuperacao();

        $this->assertFalse($outra->atualizar(['login_cesmac' => 'outra.pessoa']));

        $outra = $outra->fresh();
        $this->assertSame(['outra.pessoa', null, false, null, null], [$outra->login_cesmac, $outra->password, $outra->trocar_senha, $outra->senha_temporaria_expira_em, $outra->codigo_hash]);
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

    // --- Formato da senha (16/11/2026): 8 caracteres, 4 letras (1 maiúscula e 1 minúscula) e 4 números ---

    public function test_formato_da_senha_aponta_o_que_falta(): void
    {
        $this->assertSame([], Usuario::faltasNaSenha('Abcd1234'));
        $this->assertSame([], Usuario::faltasNaSenha('Ção9876x')); // letra com acento conta
        $this->assertSame(['4 números'], Usuario::faltasNaSenha('Abcdefgh1'));
        $this->assertSame(['4 letras'], Usuario::faltasNaSenha('Ab123456'));
        $this->assertSame(['1 letra maiúscula'], Usuario::faltasNaSenha('abcd1234'));
        $this->assertSame(['1 letra minúscula'], Usuario::faltasNaSenha('ABCD1234'));
        $this->assertSame(['8 caracteres', '4 letras', '1 letra maiúscula', '4 números'], Usuario::faltasNaSenha('ab1'));
    }

    public function test_senha_temporaria_ja_segue_o_formato(): void
    {
        Mail::fake();
        foreach (range(1, 30) as $i) {
            Usuario::criarComSenhaTemporaria(['nome' => "Pessoa {$i}", 'email' => "pessoa{$i}@parceiro.com.br", 'perfil' => 'professora']);
            $senha = Mail::sent(SenhaTemporaria::class)->last()->senha;
            $this->assertSame([], Usuario::faltasNaSenha($senha), $senha);
        }
    }
}
