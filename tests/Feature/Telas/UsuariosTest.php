<?php

namespace Tests\Feature\Telas;

use App\Livewire\UsuariosPermissoes;
use Livewire\Livewire;
use Tests\TestCase;

// Usuários e permissões (prévia visual de 27/10/2026): usuários e perfis de exemplo, nada é gravado.
// Abas Usuários/Perfis, cadastro de usuário com senha temporária, perfis prontos (o CITEC travado) e
// perfis montados pela CITEC com as permissões que dependem umas das outras.
class UsuariosTest extends TestCase
{
    public function test_pagina_abre_pelo_menu_com_os_usuarios_de_exemplo(): void
    {
        $html = $this->get(route('usuarios'))->assertOk()->getContent();

        $this->assertSeletor($html, 'h1', 1, 'Usuários e permissões');
        $this->assertSeletor($html, '#aviso-previa', 1, '/nada é salvo/');
        $this->assertSeletor($html, '#lista-usuarios [data-usuario]', 6);
        $this->assertSeletor($html, '#lista-usuarios', 1, '/Professora de TCC/');

        $link = $this->assertSeletor($html, '#conta-menu a[aria-current=page]', 1, '/Usuários e permissões/');
        $this->assertSame(route('usuarios'), $link->attr('href'));
    }

    public function test_menu_das_outras_telas_leva_para_usuarios(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertSeletor($html, '#conta-menu a[href="'.route('usuarios').'"]', 1);
        $this->assertSeletor($html, '#conta-menu [aria-disabled=true]', 0);
    }

    public function test_aba_perfis_mostra_os_quatro_perfis_prontos(): void
    {
        $html = $this->get(route('usuarios', ['aba' => 'perfis']))->getContent();

        $this->assertSeletor($html, '#lista-perfis [data-perfil]', 4);
        $citec = $this->assertSeletor($html, '#lista-perfis [data-perfil=citec]', 1, '/Acesso total/');
        $this->assertSame(0, $citec->filter('[wire\:click^=editarPerfil]')->count(), 'o perfil CITEC não se edita');
    }

    public function test_criar_usuario_entra_na_lista_com_senha_temporaria(): void
    {
        $tela = Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')->assertSet('painel', 'usuario');
        $this->assertSame(10, strlen($tela->get('formUsuario.senha')));

        $tela->set('formUsuario.nome', 'Bruno Alves')->set('formUsuario.usuario', 'bruno')
            ->set('formUsuario.email', 'bruno@cesmac.edu.br')->set('formUsuario.perfil', 'design')
            ->call('salvarUsuario')->assertHasNoErrors()->assertSet('painel', '');

        $this->assertSeletor($tela->html(), '#lista-usuarios [data-usuario]', 7);
        $this->assertSeletor($tela->html(), '#lista-usuarios [data-usuario=bruno]', 1, '/Equipe de design/');
    }

    public function test_usuario_repetido_ou_sem_perfil_nao_entra(): void
    {
        Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->set('formUsuario.nome', 'Outra')->set('formUsuario.usuario', 'citec')->set('formUsuario.perfil', '')
            ->call('salvarUsuario')->assertHasErrors(['formUsuario.usuario', 'formUsuario.perfil'])->assertSet('painel', 'usuario');
    }

    public function test_desativar_e_reativar_usuario_menos_o_da_citec(): void
    {
        $tela = Livewire::test(UsuariosPermissoes::class)->call('alternarAtivo', 'lucas');
        $this->assertSeletor($tela->html(), '[data-usuario=lucas]', 1, '/Desativado/');

        $tela->call('alternarAtivo', 'lucas');
        $this->assertSeletor($tela->html(), '[data-usuario=lucas]', 1, '/Ativo/');

        $tela->call('alternarAtivo', 'citec');
        $this->assertSeletor($tela->html(), '[data-usuario=citec]', 1, '/Ativo/');
    }

    public function test_conta_da_citec_nao_perde_o_perfil_pela_edicao(): void
    {
        $tela = Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', 'citec')
            ->set('formUsuario.perfil', 'design')->call('salvarUsuario')->assertHasNoErrors()
            ->call('alternarAtivo', 'citec');

        $this->assertSeletor($tela->html(), '[data-usuario=citec]', 1, '/CITEC.*Ativo/s');
    }

    public function test_perfil_com_nome_so_de_simbolos_ganha_identificador(): void
    {
        $tela = Livewire::test(UsuariosPermissoes::class)->call('novoPerfil')
            ->set('formPerfil.nome', '!!!')->set('formPerfil.permissoes', ['observacoes'])->call('salvarPerfil')->assertHasNoErrors()
            ->call('novoUsuario')->set('formUsuario.nome', 'Teste')->set('formUsuario.usuario', 'teste')
            ->set('formUsuario.perfil', 'perfil')->call('salvarUsuario')->assertHasNoErrors();

        $this->assertSeletor($tela->html(), '[data-usuario=teste]', 1, '/!!!/');
    }

    public function test_permissao_marcada_puxa_a_que_ela_depende_e_desmarcar_solta_as_dependentes(): void
    {
        $tela = Livewire::test(UsuariosPermissoes::class)->call('novoPerfil')->assertSet('painel', 'perfil')
            ->set('formPerfil.permissoes', ['mudar_etapas']);
        $this->assertEqualsCanonicalizing(['mudar_etapas', 'ver_quadro'], $tela->get('formPerfil.permissoes'));

        $tela->set('formPerfil.permissoes', ['mudar_etapas', 'importar']); // desmarcou "ver o quadro"
        $this->assertSame([], $tela->get('formPerfil.permissoes'));
    }

    public function test_montar_perfil_novo_a_partir_de_outro(): void
    {
        $tela = Livewire::test(UsuariosPermissoes::class)->set('aba', 'perfis')->call('novoPerfil')
            ->set('formPerfil.base', 'design');
        $this->assertContains('mudar_etapas', $tela->get('formPerfil.permissoes'));

        $tela->set('formPerfil.nome', 'Estagiário de design')->set('formPerfil.cor', 'cinza')
            ->call('salvarPerfil')->assertHasNoErrors()->assertSet('painel', '');

        $this->assertSeletor($tela->html(), '#lista-perfis [data-perfil]', 5);
        $this->assertSeletor($tela->html(), '#lista-perfis', 1, '/Estagiário de design/');
    }

    public function test_perfil_citec_nao_muda_e_os_outros_duplicam(): void
    {
        $tela = Livewire::test(UsuariosPermissoes::class)->set('aba', 'perfis')
            ->call('editarPerfil', 'citec')->assertSet('painel', '')
            ->call('duplicarPerfil', 'registro')->assertSet('painel', 'perfil')
            ->assertSet('formPerfil.nome', 'Equipe de registro (cópia)');

        $this->assertContains('mudar_etapas_registro', $tela->get('formPerfil.permissoes'));
    }
}
