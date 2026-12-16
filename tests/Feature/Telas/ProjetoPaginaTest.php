<?php

namespace Tests\Feature\Telas;

use App\Models\Usuario;
use App\Support\PreviaAcessos;
use Tests\TestCase;

// A página própria do projeto saiu (era redundante com a janela). O endereço antigo continua valendo:
// leva ao quadro do semestre do projeto com a janela dele aberta.
class ProjetoPaginaTest extends TestCase
{
    public function test_link_antigo_do_projeto_abre_a_janela_no_quadro_do_semestre_dele(): void
    {
        $projeto = $this->projetoChamado('AgilPlack'); // 2026.1
        $this->get('/projetos/'.$projeto->id)
            ->assertRedirect(route('quadros.show', ['quadro' => $projeto->quadro, 'projeto' => $projeto->id]));
    }

    public function test_projeto_inexistente_responde_404(): void
    {
        $this->get('/projetos/999')->assertNotFound();
    }

    // Auditoria de 16/12/2026: o endereço não revela projeto (nem o semestre dele) fora do que a conta enxerga.
    public function test_desenvolvedor_so_e_levado_ao_projeto_ligado_a_ele(): void
    {
        $meu = $this->projetoChamado('AgilPlack');
        $meu->update(['logins_texto' => '2021104455']);
        $outro = $this->projetoChamado('Nosso Lar');
        $this->actingAs(Usuario::criar(['nome' => 'Aluno', 'perfil' => 'desenvolvedor', 'login_cesmac' => '2021104455']));

        $this->get('/projetos/'.$outro->id)->assertNotFound();
        $this->get('/projetos/'.$meu->id)
            ->assertRedirect(route('quadros.show', ['quadro' => $meu->quadro, 'projeto' => $meu->id]));
    }

    public function test_quem_nao_ve_o_quadro_nao_abre(): void
    {
        $conta = new Usuario(['nome' => 'Sem quadro', 'email' => 'sem.quadro@cesmac.edu.br', 'perfil' => PreviaAcessos::PERSONALIZADO, 'permissoes' => ['observacoes']]);
        $conta->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();
        $this->actingAs($conta);

        $this->get('/projetos/'.$this->projetoChamado('AgilPlack')->id)->assertForbidden();
    }
}
