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
            ->set('formUsuario.nome', 'Bruno Alves')->set('formUsuario.email', ' Bruno.Alves@cesmac.edu.br ')->set('formUsuario.perfil', 'citec')
            ->call('salvarUsuario')->assertHasNoErrors()->assertSet('painel', '');

        $bruno = Usuario::porEmail('bruno.alves@cesmac.edu.br');
        $this->assertSame(['Bruno Alves', 'citec', true, true], [$bruno->nome, $bruno->perfil, $bruno->ativo, $bruno->trocar_senha]);
        Mail::assertSent(SenhaTemporaria::class, fn ($email) => $email->hasTo('bruno.alves@cesmac.edu.br'));

        $this->assertSeletor($tela->html(), '#lista-usuarios [data-usuario]', 7);
        $this->assertSeletor($tela->html(), '#lista-usuarios [data-usuario='.$bruno->id.']', 1, '/CITEC.*Nunca entrou/s');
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
            ->set('formUsuario.nome', 'Outra')->set('formUsuario.email', $email)->set('formUsuario.perfil', 'citec')->call('salvarUsuario');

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
            ->set('formUsuario.nome', 'Bruno')->set('formUsuario.email', 'bruno@cesmac.edu.br')->set('formUsuario.perfil', 'citec')
            ->call('salvarUsuario')
            ->assertHasErrors('formUsuario.email')->assertSee('Não conseguimos mandar o email')->assertSet('painel', 'usuario');

        $this->assertNull(Usuario::porEmail('bruno@cesmac.edu.br'));
    }

    public function test_conta_com_perfil_desenvolvedor_ou_cliente(): void
    {
        Mail::fake();
        // Entram pelo SSO: o aluno pela matrícula, a professora pelo usuário CESMAC; email fica de fora.
        foreach (['desenvolvedor' => ['Desenvolvedor', 'matricula', '20261234'], 'cliente' => ['Cliente', 'usuario_cesmac', 'maria.lima']] as $perfil => [$nome, $campo, $valor]) {
            Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
                ->set('formUsuario.nome', "Conta {$nome}")->set("formUsuario.{$campo}", $valor)->set('formUsuario.perfil', $perfil)
                ->call('salvarUsuario')->assertHasNoErrors();

            $conta = Usuario::where($campo, $valor)->first();
            $this->assertSame([$perfil, $nome], [$conta->perfil, $conta->nomeDoPerfil()]);
        }
    }

    // "nome@{{ … }}" no Blade é o escape de "{{": aparecia o código no lugar do domínio.
    public function test_exemplo_do_email_academico_mostra_o_dominio(): void
    {
        $html = Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')->html();

        $this->assertSeletor($html, 'input#usuario-email[placeholder="nome@cesmac.edu.br"]', 1);
    }

    // Na escolha do perfil da conta, a linha de baixo diz o que o perfil faz de verdade.
    public function test_formulario_da_conta_descreve_cliente_e_desenvolvedor(): void
    {
        $html = Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')->html();

        $this->assertSeletor($html, 'label[wire\:key=opcao-perfil-cliente]', 1, '/Escrever observações\s*·\s*vê só os projetos ligados a ele \(em breve\)/');
        $this->assertSeletor($html, 'label[wire\:key=opcao-perfil-desenvolvedor]', 1, '/Escrever observações e anexar arquivos/');
        $this->assertSeletor($html, 'label[wire\:key=opcao-perfil-cliente]', 0, '/anexos|permissões/');
    }

    public function test_perfis_ligados_a_projetos_nao_se_editam_nem_duplicam(): void
    {
        $html = $this->get(route('usuarios', ['aba' => 'perfis']))->getContent();
        $this->assertStringContainsString('Os seis primeiros vêm prontos', $html);
        foreach (['desenvolvedor', 'cliente'] as $perfil) {
            $cartao = $this->assertSeletor($html, "#lista-perfis [data-perfil={$perfil}]", 1);
            $this->assertSame(0, $cartao->filter('[wire\:click^=editarPerfil], [wire\:click^=duplicarPerfil]')->count(), $perfil);
        }

        Livewire::test(UsuariosPermissoes::class)->call('editarPerfil', 'cliente')->assertSet('painel', '')
            ->call('duplicarPerfil', 'desenvolvedor')->assertSet('painel', '');
    }

    public function test_aba_perfis_mostra_os_seis_perfis_prontos(): void
    {
        $html = $this->get(route('usuarios', ['aba' => 'perfis']))->getContent();

        $this->assertSeletor($html, '#lista-perfis [data-perfil]', 6);
        $this->assertSeletor($html, '#lista-perfis [data-perfil=desenvolvedor]', 1, '/Vê só os projetos ligados a ele \(em breve\)\./');
        $this->assertSeletor($html, '#lista-perfis [data-perfil=cliente]', 1, '/Vê só os projetos ligados a ele \(em breve\)\./');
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

        $this->assertSeletor($tela->html(), '#lista-perfis [data-perfil]', 7);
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
            ->set('formUsuario.nome', 'Rafael Lima')->set('formUsuario.email', 'rafael.lima@cesmac.edu.br')->set('formUsuario.perfil', 'personalizado')
            ->set('formUsuario.usuario_cesmac', 'rafael.lima');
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

    // --- Usuário CESMAC e matrícula (para o "Entrar com a conta CESMAC") ---

    public function test_criar_usuario_com_usuario_cesmac_e_matricula(): void
    {
        Mail::fake();
        Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->assertSet('formUsuario.usuario_cesmac', '')->assertSet('formUsuario.matricula', '')
            ->set('formUsuario.nome', 'Bruno Alves')->set('formUsuario.email', 'bruno.alves@cesmac.edu.br')->set('formUsuario.perfil', 'design')
            ->set('formUsuario.usuario_cesmac', ' Bruno.Alves ')->set('formUsuario.matricula', ' 20269999 ')
            ->call('salvarUsuario')->assertHasNoErrors()->assertSet('painel', '');

        $bruno = Usuario::porEmail('bruno.alves@cesmac.edu.br');
        $this->assertSame(['bruno.alves', '20269999'], [$bruno->usuario_cesmac, $bruno->matricula]);
    }

    // Fora da CITEC a pessoa entra só pelo SSO: o email vira contato opcional e não há senha.
    public function test_conta_fora_da_citec_sem_email_e_sem_senha(): void
    {
        Mail::fake();
        $tela = Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->set('formUsuario.nome', 'Bruno Alves')->set('formUsuario.perfil', 'design')->set('formUsuario.matricula', '20269999')
            ->call('salvarUsuario')->assertHasNoErrors()->assertSet('painel', '');

        $bruno = Usuario::where('matricula', '20269999')->sole();
        $this->assertSame([null, null, null], [$bruno->email, $bruno->usuario_cesmac, $bruno->password]);
        Mail::assertNothingSent();
        $this->assertSeletor($tela->html(), '#aviso-usuarios', 1, '/Bruno Alves.*conta CESMAC/');
    }

    public function test_conta_fora_da_citec_precisa_do_usuario_cesmac_ou_da_matricula(): void
    {
        Mail::fake();
        Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->set('formUsuario.nome', 'Bruno Alves')->set('formUsuario.email', 'bruno.alves@cesmac.edu.br')->set('formUsuario.perfil', 'design')
            ->call('salvarUsuario')
            ->assertHasErrors(['formUsuario.usuario_cesmac' => 'Preencha o usuário CESMAC ou a matrícula. É com um deles que a pessoa entra.'])
            ->assertHasNoErrors(['formUsuario.matricula', 'formUsuario.email'])
            ->assertSet('painel', 'usuario');

        $this->assertNull(Usuario::porEmail('bruno.alves@cesmac.edu.br'));
        Mail::assertNothingSent();
    }

    public function test_conta_da_citec_precisa_de_email_e_dispensa_o_login_cesmac(): void
    {
        Mail::fake();
        $tela = Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->set('formUsuario.nome', 'Outra CITEC')->set('formUsuario.perfil', 'citec')->call('salvarUsuario')
            ->assertHasErrors(['formUsuario.email' => 'Informe o email acadêmico. A conta da CITEC entra com ele.'])
            ->assertHasNoErrors(['formUsuario.usuario_cesmac']);

        $tela->set('formUsuario.email', 'outra.citec@cesmac.edu.br')->call('salvarUsuario')->assertHasNoErrors()->assertSet('painel', '');

        $nova = Usuario::porEmail('outra.citec@cesmac.edu.br');
        $this->assertSame(['citec', null, null, true], [$nova->perfil, $nova->usuario_cesmac, $nova->matricula, $nova->trocar_senha]);
        Mail::assertSent(SenhaTemporaria::class, fn ($email) => $email->hasTo('outra.citec@cesmac.edu.br'));
    }

    public function test_conta_nova_nao_pode_usar_login_cesmac_de_outra_conta(): void
    {
        Mail::fake();
        Usuario::porEmail('ana.souza@cesmac.edu.br')->update(['usuario_cesmac' => 'ana.souza', 'matricula' => '20261234']);
        $nova = fn () => Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->set('formUsuario.nome', 'Bruno Alves')->set('formUsuario.perfil', 'design');

        $nova()->set('formUsuario.usuario_cesmac', 'Ana.Souza')->call('salvarUsuario')
            ->assertHasErrors(['formUsuario.usuario_cesmac' => 'Esse login CESMAC já está em outra conta.']);
        $nova()->set('formUsuario.matricula', 'ana.souza')->call('salvarUsuario')
            ->assertHasErrors(['formUsuario.matricula' => 'Esse login CESMAC já está em outra conta.']);
        $this->assertSame(0, Usuario::where('nome', 'Bruno Alves')->count());
    }

    // Erro ao salvar não mexe no que a pessoa digitou (a normalização é só na hora de gravar).
    public function test_salvar_com_erro_nao_altera_o_que_foi_digitado(): void
    {
        Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->set('formUsuario.nome', '')->set('formUsuario.perfil', 'design')
            ->set('formUsuario.usuario_cesmac', ' Bruno.Alves ')->set('formUsuario.matricula', ' 2026AB ')
            ->call('salvarUsuario')->assertHasErrors('formUsuario.nome')
            ->assertHasNoErrors(['formUsuario.usuario_cesmac', 'formUsuario.matricula'])
            ->assertSet('formUsuario.usuario_cesmac', ' Bruno.Alves ')->assertSet('formUsuario.matricula', ' 2026AB ');
    }

    // --- Troca de perfil entre a CITEC e o resto ---

    public function test_passar_conta_para_a_citec_pede_email_e_manda_senha_temporaria(): void
    {
        Mail::fake();
        $bruno = Usuario::criar(['nome' => 'Bruno Alves', 'perfil' => 'design', 'usuario_cesmac' => 'bruno.alves']);

        $tela = Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $bruno->id)->set('formUsuario.perfil', 'citec')->call('salvarUsuario')
            ->assertHasErrors(['formUsuario.email' => 'Informe o email acadêmico. A conta da CITEC entra com ele.']);
        $this->assertSame('design', $bruno->fresh()->perfil);
        Mail::assertNothingSent();

        $tela->set('formUsuario.email', 'bruno.alves@cesmac.edu.br')->call('salvarUsuario')->assertHasNoErrors()->assertSet('painel', '')
            ->assertSee('Bruno Alves agora é da CITEC e recebeu a senha temporária em bruno.alves@cesmac.edu.br.');
        $this->assertSame(['citec', true], [$bruno->fresh()->perfil, $bruno->fresh()->trocar_senha]);
        Mail::assertSent(SenhaTemporaria::class, fn ($email) => $email->hasTo('bruno.alves@cesmac.edu.br'));
    }

    public function test_passar_para_a_citec_sem_conseguir_mandar_o_email_nao_muda_o_perfil(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP fora do ar'));
        $julia = $this->id('julia.ramos@cesmac.edu.br');

        Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $julia)->set('formUsuario.perfil', 'citec')->call('salvarUsuario')
            ->assertHasErrors('formUsuario.email')->assertSet('painel', 'usuario');

        $this->assertSame('design', Usuario::find($julia)->perfil);
    }

    public function test_tirar_outra_conta_da_citec_pede_login_cesmac_e_apaga_a_senha(): void
    {
        Mail::fake();
        $outra = Usuario::criar(['nome' => 'Outra CITEC', 'email' => 'outra.citec@cesmac.edu.br', 'perfil' => 'citec']);

        $tela = Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $outra->id)->set('formUsuario.perfil', 'design')->call('salvarUsuario')
            ->assertHasErrors('formUsuario.usuario_cesmac');
        $this->assertSame('citec', $outra->fresh()->perfil);

        $tela->set('formUsuario.usuario_cesmac', 'outra.citec')->call('salvarUsuario')->assertHasNoErrors();
        $this->assertSame(['design', null], [$outra->fresh()->perfil, $outra->fresh()->password]);
    }

    public function test_editar_usuario_carrega_troca_e_limpa_usuario_cesmac_e_matricula(): void
    {
        $id = $this->id('julia.ramos@cesmac.edu.br');
        Usuario::find($id)->update(['usuario_cesmac' => 'julia.ramos', 'matricula' => '20261111']);

        $tela = Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $id)
            ->assertSet('formUsuario.usuario_cesmac', 'julia.ramos')->assertSet('formUsuario.matricula', '20261111')
            ->set('formUsuario.usuario_cesmac', 'jramos')->call('salvarUsuario')->assertHasNoErrors();
        $this->assertSame(['jramos', '20261111'], [Usuario::find($id)->usuario_cesmac, Usuario::find($id)->matricula]);

        $tela->call('editarUsuario', $id)->set('formUsuario.usuario_cesmac', '')->call('salvarUsuario')->assertHasNoErrors();
        $this->assertSame([null, '20261111'], [Usuario::find($id)->usuario_cesmac, Usuario::find($id)->matricula]);

        $tela->call('editarUsuario', $id)->set('formUsuario.matricula', '')->call('salvarUsuario')->assertHasErrors('formUsuario.usuario_cesmac');
        $this->assertSame('20261111', Usuario::find($id)->matricula);
    }

    public function test_janela_do_usuario_tem_usuario_cesmac_e_matricula_opcionais_com_explicacao(): void
    {
        $id = $this->id('julia.ramos@cesmac.edu.br');
        Usuario::find($id)->update(['usuario_cesmac' => 'julia.ramos', 'matricula' => '20261111']);

        foreach ([Livewire::test(UsuariosPermissoes::class)->call('novoUsuario'), Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $id)] as $tela) {
            $html = $tela->html();
            $this->assertSeletor($html, '#conta-cesmac legend', 1, '/Conta CESMAC.*opcional/s');
            $this->assertSeletor($html, '#conta-cesmac[aria-describedby=conta-cesmac-dica]', 1);
            $this->assertSeletor($html, '#conta-cesmac-dica', 1, '/Preencha um dos dois.*professores.*usuário.*alunos.*matrícula/s');
            $this->assertSeletor($html, 'label[for=usuario-cesmac]', 1, 'Usuário CESMAC');
            $this->assertSeletor($html, 'input#usuario-cesmac[wire\\:model="formUsuario.usuario_cesmac"]:not([required])', 1);
            $this->assertSeletor($html, 'label[for=usuario-matricula]', 1, 'Matrícula');
            $this->assertSeletor($html, 'input#usuario-matricula[wire\\:model="formUsuario.matricula"]:not([required])', 1);
        }
    }

    public function test_erro_no_usuario_cesmac_e_na_matricula_aparece_junto_do_campo(): void
    {
        $html = Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $this->id('julia.ramos@cesmac.edu.br'))
            ->set('formUsuario.usuario_cesmac', 'julia ramos')->set('formUsuario.matricula', 'a b')->call('salvarUsuario')->html();

        foreach (['usuario-cesmac', 'usuario-matricula'] as $id) {
            $this->assertSeletor($html, "input#{$id}.campo-com-erro[aria-invalid=true][aria-describedby={$id}-erro]", 1);
            $this->assertSeletor($html, "#{$id}-erro", 1, 'Use só letras, números, ponto, hífen ou sublinhado, sem espaços.');
        }
    }

    public function test_usuario_cesmac_e_matricula_nao_repetem_em_outra_conta(): void
    {
        $ana = $this->id('ana.souza@cesmac.edu.br');
        Usuario::find($ana)->update(['usuario_cesmac' => 'ana.souza', 'matricula' => '20261234']);
        $julia = $this->id('julia.ramos@cesmac.edu.br');
        $tela = fn (array $campos) => tap(Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $julia),
            fn ($tela) => collect($campos)->each(fn ($valor, $campo) => $tela->set("formUsuario.{$campo}", $valor)))->call('salvarUsuario');

        $tela(['usuario_cesmac' => 'ANA.SOUZA'])->assertHasErrors(['formUsuario.usuario_cesmac' => 'Esse login CESMAC já está em outra conta.']);
        $tela(['matricula' => '20261234'])->assertHasErrors(['formUsuario.matricula' => 'Esse login CESMAC já está em outra conta.']);
        // O SSO manda um texto só (usuário ou matrícula): também não pode repetir entre as duas colunas.
        $tela(['usuario_cesmac' => '20261234'])->assertHasErrors('formUsuario.usuario_cesmac');
        $tela(['matricula' => 'ana.souza'])->assertHasErrors('formUsuario.matricula');
        $this->assertSame(['julia.ramos', null], [Usuario::find($julia)->usuario_cesmac, Usuario::find($julia)->matricula]);

        // A própria conta pode continuar com os mesmos valores (e repetir o usuário como matrícula).
        Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $ana)->set('formUsuario.matricula', 'ana.souza')
            ->call('salvarUsuario')->assertHasNoErrors();
    }

    public function test_usuario_cesmac_e_matricula_com_formato_estranho_sao_recusados(): void
    {
        $julia = $this->id('julia.ramos@cesmac.edu.br');

        Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $julia)
            ->set('formUsuario.usuario_cesmac', 'julia ramos')->set('formUsuario.matricula', str_repeat('1', 61))
            ->call('salvarUsuario')->assertHasErrors([
                'formUsuario.usuario_cesmac' => 'Use só letras, números, ponto, hífen ou sublinhado, sem espaços.',
                'formUsuario.matricula' => 'max',
            ]);
        Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $julia)
            ->set('formUsuario.usuario_cesmac', 'julia@cesmac.edu.br')->call('salvarUsuario')->assertHasErrors('formUsuario.usuario_cesmac');
    }
}
