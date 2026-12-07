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
        $this->assertSeletor($html, '#lista-usuarios [data-usuario]', 7);
        $this->assertSeletor($html, '#lista-usuarios', 1, '/Professora de TCC/');
        $this->assertSeletor($html, '#lista-usuarios [data-usuario='.$this->id('pedro.nunes@cesmac.edu.br').']', 1, '/Desativado/');

        $link = $this->assertSeletor($html, '#conta-menu a[aria-current=page]', 1, '/Usuários e permissões/');
        $this->assertSame(route('usuarios'), $link->attr('href'));
        $this->assertSeletor($html, '#conta-menu', 1, '/Equipe CITEC.*Perfil CITEC/s');
    }

    // 04/12/2026: a etiqueta do Desenvolvedor fica na cor padrão; o roxo continua entre as cores escolhíveis.
    public function test_perfil_desenvolvedor_usa_a_cor_padrao(): void
    {
        $desenvolvedor = collect(PreviaAcessos::perfis())->firstWhere('id', 'desenvolvedor');

        $this->assertSame('cinza', $desenvolvedor['cor']);
        $this->assertArrayHasKey('roxo', PreviaAcessos::CORES);
    }

    public function test_menu_das_outras_telas_leva_para_usuarios(): void
    {
        $this->assertSeletor($this->get('/')->getContent(), '#conta-menu a[href="'.route('usuarios').'"]', 1);
    }

    // 04/12/2026: saiu o aviso de "Em construção" do topo da tela.
    public function test_tela_nao_mostra_aviso_de_em_construcao(): void
    {
        $html = $this->get(route('usuarios'))->assertOk()->getContent();

        $this->assertSeletor($html, '#aviso-previa', 0);
        $this->assertStringNotContainsString('Em construção', $html);
        $this->assertStringNotContainsString('Em construção', $this->get(route('usuarios', ['aba' => 'perfis']))->assertOk()->getContent());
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

        $this->assertSeletor($tela->html(), '#lista-usuarios [data-usuario]', 8);
        $this->assertSeletor($tela->html(), '#lista-usuarios [data-usuario='.$bruno->id.']', 1, '/CITEC.*Nunca entrou/s');
        $this->assertSeletor($tela->html(), '#aviso-usuarios', 1, '/bruno.alves@cesmac.edu.br/');
    }

    public function test_janela_do_usuario_novo_explica_a_senha_por_email(): void
    {
        $html = Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')->set('formUsuario.acesso', 'externo')->html();

        $this->assertSeletor($html, 'input#usuario-email[type=email]', 1);
        $this->assertSeletor($html, 'input#usuario-login', 0, 'o login é o email');
        $this->assertSeletor($html, '#usuario-senha', 0, 'a senha não aparece para a CITEC');
        $this->assertSeletor($html, '#explica-senha', 1, '/senha temporária/');
    }

    public function test_email_da_conta_externa_e_obrigatorio_e_nao_repete(): void
    {
        Mail::fake();
        $tela = fn (string $email) => Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')->set('formUsuario.acesso', 'externo')
            ->set('formUsuario.nome', 'Outra')->set('formUsuario.email', $email)->set('formUsuario.perfil', 'citec')->call('salvarUsuario');

        $tela('')->assertHasErrors(['formUsuario.email' => 'required']);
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
        foreach (['desenvolvedor' => ['Desenvolvedor', '20261234'], 'cliente' => ['Cliente', 'maria.lima']] as $perfil => [$nome, $login]) {
            Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
                ->set('formUsuario.nome', "Conta {$nome}")->set('formUsuario.login_cesmac', $login)->set('formUsuario.perfil', $perfil)
                ->call('salvarUsuario')->assertHasNoErrors();

            $conta = Usuario::porLoginCesmac($login);
            $this->assertSame([$perfil, $nome], [$conta->perfil, $conta->nomeDoPerfil()]);
        }
    }

    // "nome@{{ … }}" no Blade é o escape de "{{": o exemplo mostrava código. Agora é um email genérico,
    // porque a conta externa aceita qualquer domínio.
    public function test_exemplo_do_email_e_generico_e_sem_codigo(): void
    {
        $html = Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')->html();

        $this->assertSeletor($html, 'input#usuario-email[placeholder="nome@exemplo.com"]', 1);
        $this->assertStringNotContainsString('{{', $html);
    }

    // Na escolha do perfil da conta, a linha de baixo diz o que o perfil faz de verdade.
    public function test_formulario_da_conta_descreve_cliente_e_desenvolvedor(): void
    {
        $html = Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')->html();

        $this->assertSeletor($html, 'label[wire\:key=opcao-perfil-cliente]', 1, '/escrever observações\s*·\s*vê só os projetos com a matrícula ou o usuário CESMAC dele/');
        $this->assertSeletor($html, 'label[wire\:key=opcao-perfil-desenvolvedor]', 1, '/escrever observações e anexar arquivos/');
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
        $this->assertSeletor($html, '#lista-perfis [data-perfil=desenvolvedor]', 1, '/Vê só os projetos com a matrícula ou o usuário CESMAC dele\./');
        $this->assertSeletor($html, '#lista-perfis [data-perfil=cliente]', 1, '/Vê só os projetos com a matrícula ou o usuário CESMAC dele\./');
        $citec = $this->assertSeletor($html, '#lista-perfis [data-perfil=citec]', 1, '/Acesso total/');
        $this->assertSame(0, $citec->filter('[wire\:click^=editarPerfil]')->count(), 'o perfil CITEC não se edita');
    }

    public function test_permissao_marcada_puxa_a_que_ela_depende_e_desmarcar_solta_as_dependentes(): void
    {
        $tela = Livewire::test(UsuariosPermissoes::class)->call('novoPerfil')->assertSet('painel', 'perfil')
            ->set('formPerfil.permissoes', ['mudar_etapas']);
        // "Mudar etapas" é uma lista: marcada sozinha, já vem com todas as etapas.
        $this->assertEqualsCanonicalizing(['mudar_etapas', 'ver_quadro', ...PreviaAcessos::LISTAS['mudar_etapas']], $tela->get('formPerfil.permissoes'));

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
            ->set('formUsuario.login_cesmac', 'rafael.lima');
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

    // --- Acadêmico (login CESMAC, entra pelo SSO) ou externo (email e senha) — 13/11/2026 ---

    private function novaConta(array $campos)
    {
        Mail::fake();
        $tela = Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')->set('formUsuario.nome', 'Bruno Alves')->set('formUsuario.perfil', 'design');
        foreach ($campos as $campo => $valor) {
            $tela->set("formUsuario.{$campo}", $valor);
        }

        return $tela->call('salvarUsuario');
    }

    public function test_conta_nova_comeca_academica(): void
    {
        $html = Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')->assertSet('formUsuario.acesso', 'academico')->html();

        $this->assertSeletor($html, 'input[type=radio][wire\:model\.live="formUsuario.acesso"]', 2);
        $this->assertSeletor($html, 'label[for=usuario-login-cesmac]', 1, 'Usuário CESMAC ou matrícula');
        $this->assertSeletor($html, 'input#usuario-login-cesmac[placeholder="nome.sobrenome ou 20261234"]', 1);
        $this->assertSeletor($html, 'label[for=usuario-email]', 1, '/Email\s*\(opcional\)/');
        $this->assertSeletor($html, '#explica-senha', 0, 'conta acadêmica não tem senha');
    }

    public function test_criar_conta_academica_so_com_o_login_cesmac(): void
    {
        $tela = $this->novaConta(['login_cesmac' => ' Bruno.Alves '])->assertHasNoErrors()->assertSet('painel', '');

        $bruno = Usuario::porLoginCesmac('bruno.alves');
        $this->assertSame([null, null], [$bruno->email, $bruno->password]);
        Mail::assertNothingSent();
        $this->assertSeletor($tela->html(), '#aviso-usuarios', 1, '/Bruno Alves já pode entrar com a conta CESMAC/');
        $this->assertSeletor($tela->html(), '#lista-usuarios [data-usuario='.$bruno->id.']', 1, '/bruno\.alves/');
    }

    public function test_conta_academica_precisa_do_login_cesmac(): void
    {
        $this->novaConta(['email' => 'bruno@cesmac.edu.br'])
            ->assertHasErrors(['formUsuario.login_cesmac' => 'Informe o usuário CESMAC ou a matrícula.'])->assertHasNoErrors('formUsuario.email');
    }

    public function test_criar_conta_externa_de_parceiro_com_qualquer_dominio(): void
    {
        $tela = $this->novaConta(['acesso' => 'externo', 'email' => 'Contato@Empresa.com.br', 'login_cesmac' => 'ignorado'])->assertHasNoErrors();

        $conta = Usuario::porEmail('contato@empresa.com.br');
        $this->assertSame([null, true], [$conta->login_cesmac, $conta->trocar_senha]);
        Mail::assertSent(SenhaTemporaria::class, fn ($email) => $email->hasTo('contato@empresa.com.br'));
        $this->assertSeletor($tela->html(), '#aviso-usuarios', 1, '/recebeu a senha temporária em contato@empresa\.com\.br/');
    }

    public function test_conta_externa_precisa_do_email(): void
    {
        $this->novaConta(['acesso' => 'externo'])->assertHasErrors(['formUsuario.email' => 'Informe o email. A pessoa entra com ele.']);
    }

    public function test_janela_da_conta_externa_mostra_o_email_e_esconde_o_login_cesmac(): void
    {
        $html = Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')->set('formUsuario.acesso', 'externo')->html();

        $this->assertSeletor($html, 'input#usuario-login-cesmac', 0);
        $this->assertSeletor($html, 'input#usuario-email[placeholder="nome@exemplo.com"]', 1);
        $this->assertSeletor($html, 'label[for=usuario-email]', 1, '/^\s*Email\s*$/');
    }

    public function test_perfil_citec_e_sempre_externo(): void
    {
        Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')->set('formUsuario.perfil', 'citec')->assertSet('formUsuario.acesso', 'externo');

        $this->novaConta(['perfil' => 'citec', 'acesso' => 'academico', 'login_cesmac' => 'outra.citec', 'email' => 'outra@cesmac.edu.br'])
            ->assertHasErrors(['formUsuario.acesso' => 'A conta da CITEC entra com email e senha.']);
        $this->assertNull(Usuario::porEmail('outra@cesmac.edu.br'));
    }

    public function test_login_cesmac_nao_repete_nem_aceita_formato_estranho(): void
    {
        $this->novaConta(['login_cesmac' => 'ANA.SOUZA'])->assertHasErrors(['formUsuario.login_cesmac' => 'Esse login CESMAC já está em outra conta.']);
        $this->novaConta(['login_cesmac' => 'bruno alves'])->assertHasErrors(['formUsuario.login_cesmac' => 'Use só letras, números, ponto, hífen ou sublinhado, sem espaços.']);
        $this->novaConta(['login_cesmac' => str_repeat('1', 61)])->assertHasErrors(['formUsuario.login_cesmac' => 'Use até 60 caracteres.']);
    }

    public function test_erro_nao_altera_o_que_foi_digitado(): void
    {
        $this->novaConta(['login_cesmac' => ' Bruno.Alves ', 'nome' => ''])->assertHasErrors('formUsuario.nome')
            ->assertHasNoErrors('formUsuario.login_cesmac')->assertSet('formUsuario.login_cesmac', ' Bruno.Alves ');
    }

    public function test_editar_abre_com_o_tipo_certo(): void
    {
        $julia = Usuario::porEmail('julia.ramos@cesmac.edu.br')->id;
        $parceiro = Usuario::porEmail('contato@parceiro.com.br')->id;

        Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $julia)
            ->assertSet('formUsuario.acesso', 'academico')->assertSet('formUsuario.login_cesmac', 'julia.ramos')
            ->call('editarUsuario', $parceiro)->assertSet('formUsuario.acesso', 'externo')->assertSet('formUsuario.login_cesmac', '');
    }

    public function test_passar_de_academica_para_externa_pede_email_e_manda_senha(): void
    {
        Mail::fake();
        $bruno = Usuario::criar(['nome' => 'Bruno Alves', 'perfil' => 'design', 'login_cesmac' => 'bruno.alves']);

        $tela = Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $bruno->id)->set('formUsuario.acesso', 'externo')->call('salvarUsuario')
            ->assertHasErrors(['formUsuario.email' => 'Informe o email. A pessoa entra com ele.']);
        $this->assertSame('bruno.alves', $bruno->fresh()->login_cesmac);

        $tela->set('formUsuario.email', 'bruno@parceiro.com.br')->call('salvarUsuario')->assertHasNoErrors();
        $this->assertSame([null, true], [$bruno->fresh()->login_cesmac, $bruno->fresh()->trocar_senha]);
        Mail::assertSent(SenhaTemporaria::class, fn ($email) => $email->hasTo('bruno@parceiro.com.br'));
        $this->assertSeletor($tela->html(), '#aviso-usuarios', 1, '/Bruno Alves agora entra com email e senha e recebeu a senha temporária em bruno@parceiro\.com\.br/');
    }

    public function test_passar_de_externa_para_academica_apaga_a_senha(): void
    {
        $parceiro = Usuario::porEmail('contato@parceiro.com.br');

        Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $parceiro->id)
            ->set('formUsuario.acesso', 'academico')->set('formUsuario.login_cesmac', 'parceiro.cesmac')->call('salvarUsuario')->assertHasNoErrors();

        $this->assertSame(['parceiro.cesmac', null], [$parceiro->fresh()->login_cesmac, $parceiro->fresh()->password]);
    }
}
