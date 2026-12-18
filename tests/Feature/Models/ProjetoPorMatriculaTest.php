<?php

namespace Tests\Feature\Models;

use App\Models\Projeto;
use App\Models\Usuario;
use App\Support\PreviaAcessos;
use Tests\TestCase;

// Projetos ligados a matrículas (16/11/2026): o aluno desenvolvedor e a professora cliente entram pelo login
// acadêmico e veem só os projetos que têm o login CESMAC deles (matrícula ou usuário).
class ProjetoPorMatriculaTest extends TestCase
{
    private function academico(string $perfil, string $login): Usuario
    {
        return Usuario::criar(['nome' => 'Pessoa '.$login, 'perfil' => $perfil, 'login_cesmac' => $login]);
    }

    public function test_logins_sao_guardados_normalizados_e_sem_repeticao(): void
    {
        $projeto = $this->projetoChamado('Biomedcells 2.0');

        $projeto->update(['logins_texto' => " 2021104455, Ana.Souza;2021104455\n 2021108821  "]);

        $this->assertSame(['2021104455', 'ana.souza', '2021108821'], $projeto->fresh()->logins_cesmac);
        $this->assertSame('2021104455, ana.souza, 2021108821', $projeto->fresh()->logins_texto);
    }

    public function test_texto_vazio_tira_todos_os_logins(): void
    {
        $projeto = $this->projetoChamado('Biomedcells 2.0');
        $projeto->update(['logins_texto' => '2021104455']);

        $projeto->update(['logins_texto' => '  ']);

        $this->assertSame([], $projeto->fresh()->logins_cesmac);
    }

    public function test_login_com_caractere_estranho_nao_passa_na_validacao(): void
    {
        $this->assertSame([], Projeto::errosNosLogins('2021104455, ana.souza, joao_lima-2'));
        $this->assertSame(['ana souza@x', 'joão'], Projeto::errosNosLogins("2021104455; ana souza@x\njoão"));
    }

    public function test_email_cesmac_no_acesso_do_projeto_guarda_so_o_login(): void
    {
        $projeto = $this->projetoChamado('Biomedcells 2.0');

        $projeto->update(['logins_texto' => 'Alan.Farias@cesmac.edu.br, alan.farias, 2021104455@CESMAC.EDU.BR']);

        $this->assertSame(['alan.farias', '2021104455'], $projeto->fresh()->logins_cesmac);
        $this->assertSame(['ana@gmail.com'], Projeto::errosNosLogins('ana@gmail.com, bia@cesmac.edu.br'));
    }

    // Espaço não separa: um nome digitado no lugar da matrícula é recusado, em vez de virar dois logins.
    public function test_nome_com_espaco_e_recusado_e_nao_vira_dois_logins(): void
    {
        $this->assertSame(['paula reis'], Projeto::errosNosLogins('Paula Reis, 2021104455'));
        $this->assertSame(['paula reis', '2021104455'], Projeto::loginsDoTexto('Paula Reis, 2021104455'));
    }

    public function test_desenvolvedor_e_cliente_veem_so_os_projetos_ligados(): void
    {
        $biomed = $this->projetoChamado('Biomedcells 2.0');
        $biomed->update(['logins_texto' => '2021104455, ana.cliente']);
        $dev = $this->academico('desenvolvedor', '2021104455');
        $cliente = $this->academico('cliente', 'Ana.Cliente');
        $semVinculo = $this->academico('desenvolvedor', '2029999999');

        $this->assertSame([$biomed->id], Projeto::visiveisPara($dev)->pluck('id')->all());
        $this->assertSame([$biomed->id], Projeto::visiveisPara($cliente)->pluck('id')->all());
        $this->assertSame([], Projeto::visiveisPara($semVinculo)->pluck('id')->all());
        $this->assertTrue($biomed->visivelPara($dev));
        $this->assertFalse($biomed->visivelPara($semVinculo));
    }

    public function test_os_outros_perfis_veem_todos_os_projetos(): void
    {
        $total = Projeto::count();

        foreach (['citec@cesmac.edu.br', 'ana.souza@cesmac.edu.br', 'pedro.nunes@cesmac.edu.br'] as $email) {
            $this->assertSame($total, Projeto::visiveisPara(Usuario::porEmail($email))->count(), $email);
        }
    }

    // Desenvolvedor ou Cliente sem login CESMAC (não deveria existir) não vê nada, em vez de ver tudo.
    public function test_perfil_ligado_a_projetos_sem_login_nao_ve_nada(): void
    {
        $semLogin = new Usuario(['nome' => 'Sem login', 'perfil' => 'cliente']);

        $this->assertSame(0, Projeto::visiveisPara($semLogin)->count());
    }

    public function test_perfis_ligados_a_projetos_veem_o_quadro(): void
    {
        $dev = $this->academico('desenvolvedor', '2021104455');
        $cliente = $this->academico('cliente', 'ana.cliente');

        foreach ([$dev, $cliente] as $usuario) {
            $this->assertTrue($usuario->veSoProjetosLigados());
            $this->assertTrue($usuario->pode('ver_quadro'));
            $this->assertTrue($usuario->pode('observacoes'));
            $this->assertFalse($usuario->pode('mudar_etapas'));
            $this->assertFalse($usuario->pode('editar_projetos'));
        }
        $this->assertTrue($dev->pode('anexos'));
        $this->assertFalse($cliente->pode('anexos'));
        $this->assertFalse(Usuario::porEmail('citec@cesmac.edu.br')->veSoProjetosLigados());
        $this->assertStringNotContainsString('em breve', PreviaAcessos::ESCOPO_PROJETOS);
    }

    public function test_vinculo_acompanha_o_projeto_transferido(): void
    {
        $projeto = $this->projetoChamado('Biomedcells 2.0');
        $projeto->update(['logins_texto' => '2021104455']);

        $projeto->transferirPara($this->quadroDoSemestre('2026.1'));

        $this->assertSame(['2021104455'], $projeto->fresh()->logins_cesmac);
    }
}
