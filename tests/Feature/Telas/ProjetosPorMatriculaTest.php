<?php

namespace Tests\Feature\Telas;

use App\Livewire\AnexosProjeto;
use App\Livewire\BuscaProjetos;
use App\Livewire\FormularioProjeto;
use App\Livewire\ObservacaoProjeto;
use App\Livewire\QuadroProjetos;
use App\Livewire\RegistroProjetos;
use App\Livewire\UsuariosPermissoes;
use App\Models\Projeto;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

// Desenvolvedor e Cliente (16/11/2026): entram pelo login acadêmico e veem o quadro e o registro de sempre,
// mas só com os projetos que têm a matrícula ou o usuário CESMAC deles.
class ProjetosPorMatriculaTest extends TestCase
{
    private const MATRICULA = '2021104455';

    private Projeto $meu;

    private Projeto $outro;

    protected function setUp(): void
    {
        parent::setUp();
        $this->meu = $this->projetoChamado('Biomedcells 2.0'); // 2026.2, o semestre vigente nos testes
        $this->meu->update(['logins_texto' => self::MATRICULA]);
        $this->outro = $this->meu->quadro->projetos()->whereKeyNot($this->meu->id)->firstOrFail();
    }

    private function entrarComoAluno(string $perfil = 'desenvolvedor', string $login = self::MATRICULA): Usuario
    {
        $usuario = Usuario::criar(['nome' => 'Aluno', 'perfil' => $perfil, 'login_cesmac' => $login]);
        $this->actingAs($usuario);

        return $usuario;
    }

    public function test_quadro_mostra_so_os_projetos_ligados(): void
    {
        $this->entrarComoAluno();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString($this->meu->nome, $html);
        $this->assertStringNotContainsString($this->outro->nome, $html);
        $this->assertSame(1, array_sum(Livewire::test(QuadroProjetos::class)->viewData('contagens')));
        Livewire::test(QuadroProjetos::class)->set('visao', 'etapas')
            ->assertViewHas('colunas', fn (array $colunas) => collect($colunas)->sum(fn ($coluna) => $coluna['projetos']->count()) === 1);
    }

    public function test_raiz_abre_o_semestre_mais_recente_com_projeto_ligado(): void
    {
        $this->meu->update(['logins_texto' => '']);
        $antigo = $this->quadroDoSemestre('2026.1')->projetos()->firstOrFail();
        $antigo->update(['logins_texto' => self::MATRICULA]);
        $this->entrarComoAluno();

        $this->assertSame('2026.1', Livewire::test(QuadroProjetos::class)->get('quadro')->semestre);
    }

    public function test_sem_projeto_ligado_ve_o_semestre_vigente_vazio(): void
    {
        $this->entrarComoAluno(login: '2029999999');

        $tela = Livewire::test(QuadroProjetos::class)->assertOk();

        $this->assertSame('2026.2', $tela->get('quadro')->semestre);
        $this->assertSame(0, array_sum($tela->viewData('contagens')));
    }

    public function test_menu_lista_so_os_semestres_com_projeto_ligado_e_o_aberto(): void
    {
        $this->quadroDoSemestre('2026.1')->projetos()->firstOrFail()->update(['logins_texto' => self::MATRICULA]);
        $this->entrarComoAluno();

        $quadros = Livewire::test(QuadroProjetos::class)->viewData('quadros');

        $this->assertSame(['2026.2', '2026.1'], $quadros->pluck('semestre')->all());
        $this->assertSame([1, 1], $quadros->pluck('projetos_count')->all());
    }

    public function test_projeto_de_fora_nao_abre_nem_pela_url(): void
    {
        $this->entrarComoAluno();

        Livewire::withQueryParams(['projeto' => $this->outro->id])->test(QuadroProjetos::class)->assertSet('projeto', null);
        Livewire::test(QuadroProjetos::class)->call('abrir', $this->outro->id)->assertSet('projeto', null);
        Livewire::test(QuadroProjetos::class)->call('abrir', $this->meu->id)->assertSet('projeto', $this->meu->id);
    }

    public function test_busca_acha_so_os_projetos_ligados(): void
    {
        $this->entrarComoAluno();

        $tela = Livewire::test(BuscaProjetos::class, ['quadro' => $this->meu->quadro]);

        $this->assertSame([$this->meu->id], $tela->viewData('projetos')->pluck('id')->all());
        $tela->call('abrir', $this->outro->id)->assertNotDispatched('abrir-projeto')->assertNoRedirect();
    }

    public function test_registro_mostra_so_os_concluidos_ligados(): void
    {
        $concluidos = Projeto::where('status', 'concluido')->orderBy('id')->take(2)->get();
        $this->assertCount(2, $concluidos);
        [$meuConcluido, $outroConcluido] = [$concluidos[0], $concluidos[1]];
        $meuConcluido->update(['logins_texto' => self::MATRICULA]);
        $this->entrarComoAluno('cliente');

        $tela = Livewire::test(RegistroProjetos::class, ['quadro' => $meuConcluido->quadro]);

        $this->assertContains($meuConcluido->id, $tela->viewData('projetos')->pluck('id')->all());
        $this->assertNotContains($outroConcluido->id, $tela->viewData('projetos')->pluck('id')->all());
        $this->assertSame(1, array_sum($tela->viewData('contagens')));
        Livewire::withQueryParams(['projeto' => $outroConcluido->id])->test(RegistroProjetos::class, ['quadro' => $outroConcluido->quadro])
            ->assertViewHas('aberto', null);
    }

    public function test_anexo_de_projeto_de_fora_nao_abre(): void
    {
        Storage::fake('local');
        $meuAnexo = $this->meu->anexarArquivo(UploadedFile::fake()->create('termo.pdf', 10, 'application/pdf'));
        $outroAnexo = $this->outro->anexarArquivo(UploadedFile::fake()->create('termo.pdf', 10, 'application/pdf'));
        $this->entrarComoAluno();

        $this->get(route('anexos.show', $meuAnexo))->assertOk();
        $this->get(route('anexos.show', $outroAnexo))->assertForbidden();
    }

    public function test_desenvolvedor_escreve_recado_e_anexa_no_projeto_dele(): void
    {
        $this->entrarComoAluno();

        Livewire::test(ObservacaoProjeto::class, ['projeto' => $this->meu])->set('texto', 'Subi o vídeo da demo')->call('salvar')->assertOk();
        Livewire::test(AnexosProjeto::class, ['projeto' => $this->meu])->set('url', 'https://exemplo.com/demo')->call('salvarLink')->assertOk();

        $this->assertSame('Desenvolvedor', $this->meu->recados()->latest('id')->first()->equipe);
        $this->assertSame(1, $this->meu->anexos()->count());
    }

    public function test_cliente_escreve_recado_mas_nao_anexa(): void
    {
        $this->entrarComoAluno('cliente');

        Livewire::test(ObservacaoProjeto::class, ['projeto' => $this->meu])->set('texto', 'Ficou ótimo')->call('salvar')->assertOk();
        Livewire::test(AnexosProjeto::class, ['projeto' => $this->meu])->set('url', 'https://exemplo.com')->call('salvarLink')->assertForbidden();
    }

    public function test_quadro_do_aluno_nao_tem_botoes_de_mudar(): void
    {
        $this->entrarComoAluno();

        $html = $this->get("/?projeto={$this->meu->id}")->assertOk()->getContent();

        $this->assertSeletor($html, 'a[wire\:click\.prevent=novo]', 0);
        $this->assertSeletor($html, 'a[wire\:click\.prevent=importar]', 0);
        $this->assertSeletor($html, '[aria-controls=janela-exportar]', 0);
        $this->assertSeletor($html, '[role=dialog] button[wire\:click=editar]', 0);
        $this->assertSeletor($html, '[role=dialog] [wire\:click^=mudarEstado]', 0);
        $this->assertSeletor($html, '[role=dialog] button[wire\:click=escrever]', 1);
    }

    // --- O vínculo no formulário do projeto (CITEC) ---

    public function test_citec_liga_matriculas_no_formulario_do_projeto(): void
    {
        Livewire::test(FormularioProjeto::class, ['quadro' => $this->outro->quadro, 'projeto' => $this->outro])
            ->assertSet('logins_texto', '')
            ->set('logins_texto', '2021108821, Ana.Cliente')->call('salvar')->assertHasNoErrors();

        $this->assertSame(['2021108821', 'ana.cliente'], $this->outro->fresh()->logins_cesmac);
        Livewire::test(FormularioProjeto::class, ['quadro' => $this->meu->quadro, 'projeto' => $this->meu])->assertSet('logins_texto', self::MATRICULA);
    }

    public function test_login_invalido_no_formulario_mostra_erro(): void
    {
        Livewire::test(FormularioProjeto::class, ['quadro' => $this->outro->quadro, 'projeto' => $this->outro])
            ->set('logins_texto', '2021108821, Paula Reis')->call('salvar')
            ->assertHasErrors('logins_texto');

        $this->assertSame([], $this->outro->fresh()->logins_cesmac);
        $html = Livewire::test(FormularioProjeto::class, ['quadro' => $this->outro->quadro, 'projeto' => $this->outro])->html();
        $this->assertSeletor($html, 'input#logins_texto[aria-describedby=logins_texto_ajuda]', 1);
    }

    public function test_detalhe_mostra_as_matriculas_so_para_quem_edita_projetos(): void
    {
        $html = $this->get("/?projeto={$this->meu->id}")->getContent();
        $this->assertSeletor($html, '[role=dialog] #acesso-cesmac', 1, '/'.self::MATRICULA.'/');

        $this->entrarComoAluno();
        $html = $this->get("/?projeto={$this->meu->id}")->getContent();
        $this->assertSeletor($html, '[role=dialog] #acesso-cesmac', 0);
    }

    // --- A conta (tela de usuários) ---

    // Sem login CESMAC a conta não acharia projeto nenhum: Desenvolvedor e Cliente são sempre acadêmicos.
    public function test_desenvolvedor_e_cliente_so_podem_ser_contas_academicas(): void
    {
        Mail::fake();

        foreach (['desenvolvedor', 'cliente'] as $perfil) {
            Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
                ->set('formUsuario.nome', 'Parceiro')->set('formUsuario.acesso', 'externo')
                ->set('formUsuario.email', "{$perfil}@parceiro.com.br")->set('formUsuario.perfil', $perfil)
                ->call('salvarUsuario')->assertHasErrors(['formUsuario.acesso' => 'in']);
        }
        $this->assertNull(Usuario::porEmail('desenvolvedor@parceiro.com.br'));

        Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->set('formUsuario.nome', 'Aluna')->set('formUsuario.acesso', 'academico')
            ->set('formUsuario.login_cesmac', '2021108821')->set('formUsuario.perfil', 'desenvolvedor')
            ->call('salvarUsuario')->assertHasNoErrors();
        $this->assertSame('desenvolvedor', Usuario::porLoginCesmac('2021108821')->perfil);
    }
}
