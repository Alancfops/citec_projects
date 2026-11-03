<?php

namespace Tests\Feature\Telas;

use App\Livewire\UsuariosPermissoes;
use App\Mail\SenhaTemporaria;
use App\Models\Usuario;
use App\Support\PreviaAcessos;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;

// Usuários e permissões. Desde 03/11/2026 as contas são de verdade: a CITEC cadastra pelo email acadêmico
// e a pessoa recebe a senha temporária por email. Os perfis ainda são a prévia (montar/editar perfil não
// é gravado) e, por enquanto, só "gerenciar usuários" é conferido.
class UsuariosTest extends TestCase
{
    private function id(string $email): int
    {
        return Usuario::porEmail($email)->id;
    }

    public function test_pagina_abre_pelo_menu_com_as_contas_cadastradas(): void
    {
        $html = $this->get(route('usuarios'))->assertOk()->getContent();

        $this->assertSeletor($html, 'h1', 1, 'Usuários e permissões');
        $this->assertSeletor($html, '#lista-usuarios [data-usuario]', 6);
        $this->assertSeletor($html, '#lista-usuarios', 1, '/Professora de TCC/');
        $this->assertSeletor($html, '#lista-usuarios [data-usuario='.$this->id('pedro.nunes@cesmac.edu.br').']', 1, '/Desativado/');

        $link = $this->assertSeletor($html, '#conta-menu a[aria-current=page]', 1, '/Usuários e permissões/');
        $this->assertSame(route('usuarios'), $link->attr('href'));
        $this->assertSeletor($html, '#conta-menu', 1, '/Equipe CITEC.*Perfil CITEC/s');
    }

    public function test_menu_das_outras_telas_leva_para_usuarios(): void
    {
        $this->assertSeletor($this->get('/')->getContent(), '#conta-menu a[href="'.route('usuarios').'"]', 1);
    }

    public function test_quem_nao_gerencia_usuarios_nao_ve_nem_abre_a_tela(): void
    {
        $this->entrarComo('lucas.pereira@cesmac.edu.br');

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSeletor($html, '#conta-menu a[href="'.route('usuarios').'"]', 0);
        $this->assertSeletor($html, '#conta-menu', 1, '/Lucas Pereira.*Perfil Equipe de design/s');
        $this->get(route('usuarios'))->assertForbidden();
    }

    public function test_criar_usuario_grava_e_manda_a_senha_temporaria_por_email(): void
    {
        Mail::fake();
        $tela = Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')->assertSet('painel', 'usuario')
            ->set('formUsuario.nome', 'Bruno Alves')->set('formUsuario.email', ' Bruno.Alves@cesmac.edu.br ')->set('formUsuario.perfil', 'design')
            ->call('salvarUsuario')->assertHasNoErrors()->assertSet('painel', '');

        $bruno = Usuario::porEmail('bruno.alves@cesmac.edu.br');
        $this->assertSame(['Bruno Alves', 'design', true, true], [$bruno->nome, $bruno->perfil, $bruno->ativo, $bruno->trocar_senha]);
        Mail::assertSent(SenhaTemporaria::class, fn ($email) => $email->hasTo('bruno.alves@cesmac.edu.br'));

        $this->assertSeletor($tela->html(), '#lista-usuarios [data-usuario]', 7);
        $this->assertSeletor($tela->html(), '#lista-usuarios [data-usuario='.$bruno->id.']', 1, '/Equipe de design.*Nunca entrou/s');
        $this->assertSeletor($tela->html(), '#aviso-usuarios', 1, '/bruno.alves@cesmac.edu.br/');
    }

    public function test_janela_do_usuario_novo_explica_a_senha_por_email(): void
    {
        $html = Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')->html();

        $this->assertSeletor($html, 'input#usuario-email[type=email]', 1);
        $this->assertSeletor($html, 'input#usuario-login', 0, 'o login é o email');
        $this->assertSeletor($html, '#usuario-senha', 0, 'a senha não aparece para a CITEC');
        $this->assertSeletor($html, '#explica-senha', 1, '/senha temporária/');
    }

    public function test_email_precisa_ser_academico_e_nao_repetido(): void
    {
        Mail::fake();
        $tela = fn (string $email) => Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->set('formUsuario.nome', 'Outra')->set('formUsuario.email', $email)->set('formUsuario.perfil', 'design')->call('salvarUsuario');

        $tela('')->assertHasErrors(['formUsuario.email' => 'required']);
        $tela('outra@gmail.com')->assertHasErrors('formUsuario.email')->assertSee('Use o email acadêmico (@cesmac.edu.br).');
        $tela('ANA.SOUZA@cesmac.edu.br')->assertHasErrors('formUsuario.email')->assertSee('Já existe uma conta com esse email.')->assertSet('painel', 'usuario');
        Mail::assertNothingSent();
    }

    public function test_usuario_sem_perfil_nao_entra(): void
    {
        Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->set('formUsuario.nome', 'Outra')->set('formUsuario.email', 'outra@cesmac.edu.br')->set('formUsuario.perfil', '')
            ->call('salvarUsuario')->assertHasErrors(['formUsuario.perfil'])->assertSet('painel', 'usuario');
    }

    public function test_editar_usuario_grava_sem_mandar_senha(): void
    {
        Mail::fake();
        $id = $this->id('julia.ramos@cesmac.edu.br');

        Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $id)
            ->assertSet('formUsuario.email', 'julia.ramos@cesmac.edu.br')
            ->set('formUsuario.nome', 'Júlia Ramos Lima')->set('formUsuario.perfil', 'registro')
            ->call('salvarUsuario')->assertHasNoErrors()->assertSet('painel', '');

        $this->assertSame(['Júlia Ramos Lima', 'registro'], [Usuario::find($id)->nome, Usuario::find($id)->perfil]);
        Mail::assertNothingSent();
    }

    public function test_desativar_e_reativar_usuario_menos_o_da_citec(): void
    {
        $lucas = $this->id('lucas.pereira@cesmac.edu.br');
        $citec = $this->id('citec@cesmac.edu.br');

        $tela = Livewire::test(UsuariosPermissoes::class)->call('alternarAtivo', $lucas);
        $this->assertFalse(Usuario::find($lucas)->ativo);
        $this->assertSeletor($tela->html(), "[data-usuario={$lucas}]", 1, '/Desativado/');

        $tela->call('alternarAtivo', $lucas);
        $this->assertTrue(Usuario::find($lucas)->ativo);

        $tela->call('alternarAtivo', $citec);
        $this->assertTrue(Usuario::find($citec)->ativo);
    }

    public function test_conta_da_citec_nao_perde_o_perfil_pela_edicao(): void
    {
        $citec = $this->id('citec@cesmac.edu.br');
        Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $citec)
            ->set('formUsuario.perfil', 'design')->call('salvarUsuario')->assertHasNoErrors();

        $this->assertSame('citec', Usuario::find($citec)->perfil);
    }

    public function test_perfil_montado_na_previa_nao_vai_para_uma_conta(): void
    {
        $tela = Livewire::test(UsuariosPermissoes::class)->call('novoPerfil')
            ->set('formPerfil.nome', '!!!')->set('formPerfil.permissoes', ['observacoes'])->call('salvarPerfil')->assertHasNoErrors();
        $this->assertNotNull($tela->instance()->perfil('perfil'), 'perfil só de símbolos ganha identificador');

        $tela->call('novoUsuario')->set('formUsuario.nome', 'Teste')->set('formUsuario.email', 'teste@cesmac.edu.br')
            ->set('formUsuario.perfil', 'perfil')->call('salvarUsuario')->assertHasErrors('formUsuario.perfil');
    }

    // --- Quem gerencia sem ser CITEC (revisão de 03/11) ---

    private function gestorPersonalizado(): Usuario
    {
        $gestor = new Usuario(['nome' => 'Gestora', 'email' => 'gestora@cesmac.edu.br', 'perfil' => 'personalizado', 'permissoes' => ['usuarios']]);
        $gestor->forceFill(['password' => 'qualquer-coisa', 'trocar_senha' => false])->save();
        $this->actingAs($gestor);

        return $gestor;
    }

    public function test_quem_gerencia_sem_ser_citec_nao_mexe_na_conta_da_citec_nem_da_esse_perfil(): void
    {
        Mail::fake();
        $gestor = $this->gestorPersonalizado();
        $citec = $this->id('citec@cesmac.edu.br');

        Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $citec)->assertSet('painel', '');
        Livewire::test(UsuariosPermissoes::class)->set('painel', 'usuario')
            ->set('formUsuario', ['editando' => $citec, 'nome' => 'Equipe CITEC', 'email' => 'gestora.outra@cesmac.edu.br', 'perfil' => 'citec', 'permissoes' => []])
            ->call('salvarUsuario')->assertForbidden();
        $this->assertSame('citec@cesmac.edu.br', Usuario::find($citec)->email);

        Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $gestor->id)->set('formUsuario.perfil', 'citec')
            ->call('salvarUsuario')->assertHasErrors('formUsuario.perfil');
        Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->set('formUsuario.nome', 'Nova')->set('formUsuario.email', 'nova@cesmac.edu.br')->set('formUsuario.perfil', 'citec')
            ->call('salvarUsuario')->assertHasErrors('formUsuario.perfil');
        $this->assertSame('personalizado', $gestor->fresh()->perfil);
        $this->assertNull(Usuario::porEmail('nova@cesmac.edu.br'));
    }

    public function test_permissao_inventada_nao_entra(): void
    {
        Mail::fake();
        Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->set('formUsuario', ['editando' => null, 'nome' => 'X', 'email' => 'x@cesmac.edu.br', 'perfil' => 'personalizado', 'permissoes' => ['anexos', 'inventada']])
            ->call('salvarUsuario')->assertHasErrors('formUsuario.permissoes.1');
        $this->assertNull(Usuario::porEmail('x@cesmac.edu.br'));
    }

    public function test_email_que_nao_sai_nao_deixa_conta_pela_metade(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP fora do ar'));

        Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->set('formUsuario.nome', 'Bruno')->set('formUsuario.email', 'bruno@cesmac.edu.br')->set('formUsuario.perfil', 'design')
            ->call('salvarUsuario')
            ->assertHasErrors('formUsuario.email')->assertSee('Não conseguimos mandar o email')->assertSet('painel', 'usuario');

        $this->assertNull(Usuario::porEmail('bruno@cesmac.edu.br'));
    }

    public function test_aba_perfis_mostra_os_quatro_perfis_prontos(): void
    {
        $html = $this->get(route('usuarios', ['aba' => 'perfis']))->getContent();

        $this->assertSeletor($html, '#lista-perfis [data-perfil]', 4);
        $citec = $this->assertSeletor($html, '#lista-perfis [data-perfil=citec]', 1, '/Acesso total/');
        $this->assertSame(0, $citec->filter('[wire\:click^=editarPerfil]')->count(), 'o perfil CITEC não se edita');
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

    // --- Acesso personalizado (29/10): quem não se encaixa nos perfis ganha chaves só para si ---

    private function novoPersonalizado()
    {
        Mail::fake();

        return Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->set('formUsuario.nome', 'Rafael Lima')->set('formUsuario.email', 'rafael.lima@cesmac.edu.br')->set('formUsuario.perfil', 'personalizado');
    }

    public function test_personalizado_mostra_as_chaves_todas_desligadas(): void
    {
        $html = $this->novoPersonalizado()->assertSet('formUsuario.permissoes', [])->html();

        $this->assertSeletor($html, 'input[type=radio][value=personalizado]', 1);
        $chaves = $this->assertSeletor($html, '#chaves-usuario input[type=checkbox][role=switch]', count(PreviaAcessos::PERMISSOES));
        $this->assertSame(0, $chaves->reduce(fn ($chave) => $chave->attr('checked') !== null)->count());
        $this->assertSeletor($html, '#chaves-usuario fieldset legend', 4);
    }

    public function test_chaves_seguem_as_dependencias(): void
    {
        $tela = $this->novoPersonalizado()->set('formUsuario.permissoes', ['excluir_projetos']);
        $this->assertEqualsCanonicalizing(['ver_quadro', 'editar_projetos', 'excluir_projetos'], $tela->get('formUsuario.permissoes'));

        $tela->set('formUsuario.permissoes', ['editar_projetos', 'excluir_projetos']); // desligou "Ver o quadro"
        $this->assertSame([], $tela->get('formUsuario.permissoes'));
    }

    public function test_personalizado_salva_com_as_chaves_e_aparece_na_lista(): void
    {
        $tela = $this->novoPersonalizado()->set('formUsuario.permissoes', ['ver_registro', 'anexos'])
            ->call('salvarUsuario')->assertHasNoErrors()->assertSet('painel', '');

        $rafael = Usuario::porEmail('rafael.lima@cesmac.edu.br');
        $this->assertSame(['personalizado', ['ver_registro', 'anexos']], [$rafael->perfil, $rafael->permissoes]);
        $this->assertSeletor($tela->html(), "#lista-usuarios [data-usuario={$rafael->id}]", 1, '/Personalizado/');

        // Editar traz as chaves como foram salvas.
        $tela->call('editarUsuario', $rafael->id)->assertSet('formUsuario.permissoes', ['ver_registro', 'anexos']);
    }

    public function test_personalizado_sem_chave_ligada_nao_salva(): void
    {
        $this->novoPersonalizado()->call('salvarUsuario')
            ->assertHasErrors(['formUsuario.permissoes'])->assertSee('Ligue pelo menos uma permissão.')->assertSet('painel', 'usuario');
    }

    public function test_trocar_para_um_perfil_descarta_as_chaves(): void
    {
        $tela = $this->novoPersonalizado()->set('formUsuario.permissoes', ['anexos'])
            ->set('formUsuario.perfil', 'design')->assertSet('formUsuario.permissoes', [])
            ->set('formUsuario.perfil', 'personalizado')->assertSet('formUsuario.permissoes', []);

        $tela->set('formUsuario.perfil', 'design')->call('salvarUsuario')->assertHasNoErrors();
        $this->assertNull(Usuario::porEmail('rafael.lima@cesmac.edu.br')->permissoes);
    }

    public function test_conta_da_citec_nao_vira_personalizada(): void
    {
        Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $this->id('citec@cesmac.edu.br'))
            ->set('formUsuario.perfil', 'personalizado')->set('formUsuario.permissoes', ['anexos'])->call('salvarUsuario');

        $citec = Usuario::porEmail('citec@cesmac.edu.br');
        $this->assertSame(['citec', null], [$citec->perfil, $citec->permissoes]);
    }

    // Input escondido (sr-only, position absolute) num label sem "relative" fica posicionado pelo <form>
    // da janela, longe da chave; ao receber o foco, o navegador rola o form (overflow-hidden) para
    // mostrá-lo e abre um vão em cima dos botões (bug de 29/10).
    public function test_inputs_escondidos_ficam_presos_ao_proprio_rotulo(): void
    {
        $janelas = [
            $this->novoPersonalizado()->html(),
            Livewire::test(UsuariosPermissoes::class)->call('novoPerfil')->html(),
        ];

        foreach ($janelas as $html) {
            $escondidos = (new Crawler($html))->filter('form label input.sr-only');
            $this->assertGreaterThan(0, $escondidos->count());
            $escondidos->each(fn ($input) => $this->assertContains('relative', explode(' ', $input->closest('label')->attr('class')),
                "o label do input {$input->attr('value')} precisa de \"relative\""));
        }
    }
}
