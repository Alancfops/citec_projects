<?php

namespace Tests\Feature\Telas;

use App\Livewire\Publicacoes;
use App\Models\Projeto;
use App\Models\Publicacao;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

// Publicações (14/12/2026): aba só da CITEC com os projetos concluídos de todos os semestres e a situação
// de publicação (Android, iOS, Web) e do registro no INPI de cada um. Nos dados de exemplo os concluídos são
// AgilPlack, Nosso Lar e Prof. I.A. (2026.1) e Frontend acessível... e Identifica foto (2026.2).
class PublicacoesTest extends TestCase
{
    private const FORM_VAZIO = ['android' => null, 'android_motivo' => null, 'ios' => null, 'ios_motivo' => null,
        'web' => null, 'web_motivo' => null, 'registro' => null, 'registro_numero' => null];

    private function nomes($componente): array
    {
        return $componente->viewData('projetos')->getCollection()->pluck('nome')->all();
    }

    private function editar(Projeto $projeto)
    {
        return Livewire::test(Publicacoes::class)->call('editar', $projeto->id);
    }

    public function test_so_o_perfil_citec_abre_a_aba(): void
    {
        $this->get(route('publicacoes'))->assertOk();
        $this->assertTrue(Gate::forUser(Usuario::porEmail('citec@cesmac.edu.br'))->allows('ver_publicacoes'));

        $this->entrarComo('ana.souza@cesmac.edu.br');
        $this->get(route('publicacoes'))->assertForbidden();
        $this->assertTrue(Gate::denies('ver_publicacoes'));

        $this->sairDaConta();
        $this->get(route('publicacoes'))->assertRedirect(route('login'));
    }

    public function test_lista_so_os_concluidos_de_todos_os_semestres_do_mais_recente_e_por_nome(): void
    {
        $componente = Livewire::test(Publicacoes::class);

        $this->assertSame(['Frontend acessível p/ mulheres: formação técnica com WCAG', 'Identifica foto', 'AgilPlack', 'Nosso Lar', 'Prof. I.A.'],
            $this->nomes($componente));
        $this->assertSame(5, $componente->viewData('exportaveis'));
        $this->assertSame(['2026.2', '2026.1'], $componente->viewData('semestres')->pluck('semestre')->all());

        $projeto = $componente->viewData('projetos')->first();
        $this->assertTrue($projeto->relationLoaded('publicacao'));
        $this->assertTrue($projeto->relationLoaded('quadro'));
    }

    public function test_listagem_nao_cresce_em_consultas_com_o_numero_de_projetos(): void
    {
        foreach (Projeto::where('status', 'concluido')->get() as $projeto) {
            $projeto->publicacao()->create(['android' => 'sim']);
        }

        DB::enableQueryLog();
        Livewire::test(Publicacoes::class);
        $consultas = count(DB::getQueryLog());
        DB::flushQueryLog();

        $quadro = $this->quadroDoSemestre('2026.1');
        foreach (range(1, 4) as $numero) {
            $novo = $quadro->projetos()->create(['nome' => "Extra {$numero}"]);
            $novo->forceFill(['status' => 'concluido'])->saveQuietly();
            $novo->publicacao()->create(['ios' => 'nao']);
        }

        $this->assertCount(9, Livewire::test(Publicacoes::class)->viewData('projetos'));
        DB::flushQueryLog();
        Livewire::test(Publicacoes::class);
        $this->assertSame($consultas, count(DB::getQueryLog()));
    }

    public function test_filtro_por_semestre_e_busca_sem_acento(): void
    {
        $quadro = $this->quadroDoSemestre('2026.1');

        $componente = Livewire::withQueryParams(['semestre' => (string) $quadro->id])->test(Publicacoes::class);
        $this->assertSame(['AgilPlack', 'Nosso Lar', 'Prof. I.A.'], $this->nomes($componente));

        $componente->set('semestre', '')->set('q', 'ACESSIVEL');
        $this->assertSame(['Frontend acessível p/ mulheres: formação técnica com WCAG'], $this->nomes($componente));
        $this->assertSame(1, $componente->viewData('exportaveis'));

        // A busca é só no nome do projeto (não no professor).
        $componente->set('q', 'Tacy');
        $this->assertSame([], $this->nomes($componente));
    }

    // A tela mostra o nome do app como título (quando há): a busca também olha nele e a ordem é pelo título exibido.
    public function test_busca_e_ordem_usam_o_nome_do_app_mostrado_como_titulo(): void
    {
        DB::table('projetos')->where('nome', 'Identifica foto')->update(['nome_app' => 'Ábaco']);
        DB::table('projetos')->where('nome', 'Nosso Lar')->update(['nome_app' => '']);

        $componente = Livewire::test(Publicacoes::class);
        $this->assertSame(['Identifica foto', 'Frontend acessível p/ mulheres: formação técnica com WCAG', 'AgilPlack', 'Nosso Lar', 'Prof. I.A.'],
            $this->nomes($componente));

        $componente->set('q', 'ABACO');
        $this->assertSame(['Identifica foto'], $this->nomes($componente));
        $componente->set('q', 'identifica');
        $this->assertSame(['Identifica foto'], $this->nomes($componente));
    }

    public function test_editar_abre_a_linha_com_os_campos_em_branco_e_cancelar_fecha(): void
    {
        $projeto = $this->projetoChamado('Nosso Lar');

        $this->editar($projeto)
            ->assertSet('editando', $projeto->id)
            ->assertSet('form', self::FORM_VAZIO)
            ->call('cancelar')
            ->assertSet('editando', null);
    }

    // 16/12/2026: o overflow-hidden da lista recortava a lista aberta dos seletores da linha em edição; e
    // Cancelar/Salvar ficam lado a lado (Salvar depois), não mais um embaixo do outro no computador.
    public function test_linha_em_edicao_nao_recorta_os_seletores_e_poe_cancelar_ao_lado_de_salvar(): void
    {
        $html = $this->editar($this->projetoChamado('Nosso Lar'))->html();

        $this->assertDoesNotMatchRegularExpression('/<div class="[^"]*overflow-hidden[^"]*">\s*<div aria-hidden="true"/', $html);
        $this->assertMatchesRegularExpression('/<div class="flex gap-2 [^"]*">\s*<button type="button" wire:click="cancelar"[^>]*>Cancelar<\/button>\s*<button type="submit"[^>]*>Salvar<\/button>/', $html);
        $this->assertStringNotContainsString('lg:flex-col', $html);
        // No computador os botões ficam na última coluna da grade, na mesma linha dos seletores (um rótulo
        // invisível os põe na altura dos campos), e não numa faixa própria embaixo.
        $this->assertMatchesRegularExpression('/<div class="[^"]*lg:col-span-1[^"]*">\s*<span aria-hidden="true" class="rotulo-campo invisible[^"]*">&nbsp;<\/span>\s*<div class="flex gap-2 /', $html);
        $this->assertStringNotContainsString('lg:col-span-full', $html);
    }

    public function test_salvar_cria_a_linha_de_publicacao(): void
    {
        $projeto = $this->projetoChamado('Nosso Lar');
        $this->assertNull($projeto->publicacao);

        $this->editar($projeto)
            ->set('form.android', 'sim')->set('form.ios', 'aguardando_teste')->set('form.web', 'nao_publicavel')
            ->set('form.registro', 'solicitado')
            ->call('salvar')->assertHasNoErrors()->assertSet('editando', null);

        $publicacao = $projeto->fresh()->publicacao;
        $this->assertSame(['sim', 'aguardando_teste', 'nao_publicavel', 'solicitado'],
            [$publicacao->android, $publicacao->ios, $publicacao->web, $publicacao->registro]);
        $this->assertSame(1, Publicacao::count());
    }

    public function test_editar_traz_o_que_esta_gravado(): void
    {
        $projeto = $this->projetoChamado('AgilPlack');
        $projeto->publicacao()->create(['android' => 'recusado', 'android_motivo' => 'Política de dados', 'registro' => 'registrado', 'registro_numero' => 'BR 51 2024 000565 0']);

        $this->editar($projeto)->assertSet('form', [...self::FORM_VAZIO, 'android' => 'recusado', 'android_motivo' => 'Política de dados',
            'registro' => 'registrado', 'registro_numero' => 'BR 51 2024 000565 0']);
    }

    public function test_recusado_grava_o_motivo_e_trocar_para_sim_apaga(): void
    {
        $projeto = $this->projetoChamado('AgilPlack');

        $this->editar($projeto)->set('form.ios', 'recusado')->set('form.ios_motivo', '  Faltou política de privacidade  ')
            ->call('salvar')->assertHasNoErrors();
        $this->assertSame('Faltou política de privacidade', $projeto->fresh()->publicacao->ios_motivo);

        $this->editar($projeto)->assertSet('form.ios_motivo', 'Faltou política de privacidade')
            ->set('form.ios', 'sim')->call('salvar')->assertHasNoErrors();
        $publicacao = $projeto->fresh()->publicacao;
        $this->assertSame('sim', $publicacao->ios);
        $this->assertNull($publicacao->ios_motivo);
    }

    public function test_motivo_e_opcional_e_tem_limite(): void
    {
        $projeto = $this->projetoChamado('AgilPlack');

        $this->editar($projeto)->set('form.web', 'incompativel')->call('salvar')->assertHasNoErrors();
        $this->assertSame('incompativel', $projeto->fresh()->publicacao->web);

        $this->editar($projeto)->set('form.web_motivo', str_repeat('a', 256))->call('salvar')
            ->assertHasErrors('form.web_motivo')->assertSet('editando', $projeto->id);
    }

    public function test_situacao_fora_da_lista_e_recusada(): void
    {
        $this->editar($this->projetoChamado('AgilPlack'))->set('form.android', 'publicado')->set('form.registro', 'talvez')
            ->call('salvar')->assertHasErrors(['form.android', 'form.registro']);
        $this->assertSame(0, Publicacao::count());
    }

    public function test_registrado_sem_numero_e_recusado(): void
    {
        $this->editar($this->projetoChamado('AgilPlack'))->set('form.registro', 'registrado')->set('form.registro_numero', '   ')
            ->call('salvar')->assertHasErrors('form.registro_numero');
        $this->assertSame(0, Publicacao::count());
    }

    public function test_trocar_registrado_para_solicitado_apaga_o_numero(): void
    {
        $projeto = $this->projetoChamado('AgilPlack');

        $this->editar($projeto)->set('form.registro', 'registrado')->set('form.registro_numero', 'BR 51 2024 000565 0')
            ->call('salvar')->assertHasNoErrors();
        $this->assertSame('BR 51 2024 000565 0', $projeto->fresh()->publicacao->registro_numero);

        $this->editar($projeto)->set('form.registro', 'solicitado')->call('salvar')->assertHasNoErrors();
        $publicacao = $projeto->fresh()->publicacao;
        $this->assertSame('solicitado', $publicacao->registro);
        $this->assertNull($publicacao->registro_numero);
    }

    public function test_projeto_reaberto_some_da_aba_mas_a_linha_fica_e_volta_ao_concluir(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        $projeto->publicacao()->create(['android' => 'sim']);

        $validacao = $projeto->etapas()->where('nome', 'validacao')->firstOrFail();
        $validacao->mudarPara('em_andamento');
        $this->assertNotContains('Identifica foto', $this->nomes(Livewire::test(Publicacoes::class)));
        $this->assertSame('sim', $projeto->fresh()->publicacao->android);

        $validacao->fresh()->mudarPara('concluida');
        $this->assertContains('Identifica foto', $this->nomes(Livewire::test(Publicacoes::class)));
    }

    public function test_nao_edita_projeto_que_nao_esta_concluido(): void
    {
        $projeto = $this->projetoChamado('Biomedcells 2.0');

        Livewire::test(Publicacoes::class)->call('editar', $projeto->id)->assertNotFound();
    }

    public function test_professora_nao_edita_nem_salva(): void
    {
        $projeto = $this->projetoChamado('AgilPlack');
        $componente = Livewire::test(Publicacoes::class)->call('editar', $projeto->id)->set('form.android', 'sim');

        $this->entrarComo('ana.souza@cesmac.edu.br');
        $componente->call('salvar')->assertForbidden();
        Livewire::test(Publicacoes::class)->assertForbidden();
        $this->assertSame(0, Publicacao::count());
    }

    public function test_rotulos_e_rotulo_completo_para_a_exportacao(): void
    {
        $publicacao = new Publicacao(['android' => 'recusado', 'android_motivo' => 'Sem conta de loja', 'ios' => 'incompativel',
            'web' => 'abandonado', 'registro' => 'registrado', 'registro_numero' => 'BR 51 2024 000565 0']);

        $this->assertSame('Recusado (Sem conta de loja)', $publicacao->rotuloCompleto('android'));
        $this->assertSame('Incompatível', $publicacao->rotuloCompleto('ios'));
        $this->assertSame('Abandonado ou sem dados', $publicacao->rotuloCompleto('web'));
        $this->assertSame('BR 51 2024 000565 0', $publicacao->rotuloCompleto('registro'));
        $this->assertSame('Não registrável', (new Publicacao(['registro' => 'nao_registravel']))->rotuloCompleto('registro'));
        $this->assertNull((new Publicacao)->rotuloCompleto('android'));
        $this->assertSame(['sim', 'nao', 'nao_publicavel', 'abandonado', 'suspenso', 'doado', 'aguardando_teste', 'recusado', 'incompativel'],
            array_keys(Publicacao::SITUACOES));
        $this->assertSame(['solicitado', 'registrado', 'nao_registravel'], array_keys(Publicacao::REGISTROS));
    }

    public function test_apagar_o_projeto_apaga_a_publicacao(): void
    {
        $projeto = $this->projetoChamado('AgilPlack');
        $projeto->publicacao()->create(['android' => 'sim']);

        $projeto->delete();

        $this->assertSame(0, Publicacao::count());
    }

    // O banco repete as regras (CHECK): situação da lista, motivo só com Recusado/Incompatível, número só (e
    // sempre) com Registrado.
    public function test_o_banco_recusa_combinacoes_invalidas(): void
    {
        $projetoId = $this->projetoChamado('AgilPlack')->id;
        $invalidas = [
            ['android' => 'publicado'],
            ['ios' => 'sim', 'ios_motivo' => 'fantasma'],
            ['web_motivo' => 'sem situação'],
            ['registro' => 'registrado'],
            ['registro' => 'solicitado', 'registro_numero' => 'BR 1'],
            ['registro_numero' => 'BR 1'],
        ];

        foreach ($invalidas as $campos) {
            try {
                DB::transaction(fn () => DB::table('publicacoes')->insert(['projeto_id' => $projetoId, ...$campos]));
                $this->fail('O banco aceitou '.json_encode($campos));
            } catch (QueryException $erro) {
                $this->assertStringContainsString('check', strtolower($erro->getMessage()));
            }
        }
        $this->assertSame(0, Publicacao::count());
    }

    // Detalhe por cima da aba (16/12/2026): ?projeto=ID abre o painel sem sair de Publicações.
    public function test_abre_o_detalhe_de_um_concluido_pela_url(): void
    {
        $projeto = $this->projetoChamado('Nosso Lar');

        $componente = Livewire::withQueryParams(['projeto' => (string) $projeto->id])->test(Publicacoes::class);

        $aberto = $componente->viewData('aberto');
        $this->assertTrue($aberto->is($projeto));
        foreach (['etapas', 'quadro', 'publicacao'] as $relacao) {
            $this->assertTrue($aberto->relationLoaded($relacao), $relacao);
        }
        $componente->assertSet('projeto', (string) $projeto->id);
    }

    public function test_nao_abre_projeto_nao_concluido_inexistente_ou_id_invalido(): void
    {
        $naoConcluido = Projeto::where('status', '!=', 'concluido')->firstOrFail();

        foreach ([(string) $naoConcluido->id, '999999', 'lixo', '1 or 1=1'] as $valor) {
            Livewire::withQueryParams(['projeto' => $valor])->test(Publicacoes::class)
                ->assertViewHas('aberto', null)
                ->assertSet('projeto', '');
        }
    }

    public function test_abrir_e_fechar_painel(): void
    {
        $projeto = $this->projetoChamado('Nosso Lar');

        $componente = Livewire::test(Publicacoes::class)->assertViewHas('aberto', null)
            ->call('abrir', $projeto->id)
            ->assertSet('projeto', (string) $projeto->id);
        $this->assertTrue($componente->viewData('aberto')->is($projeto));

        $componente->call('fecharPainel')->assertSet('projeto', '')->assertViewHas('aberto', null);
    }

    public function test_abrir_um_projeto_fora_da_aba_nao_abre(): void
    {
        $naoConcluido = Projeto::where('status', '!=', 'concluido')->firstOrFail();

        Livewire::test(Publicacoes::class)
            ->call('abrir', $naoConcluido->id)
            ->assertSet('projeto', '')
            ->assertViewHas('aberto', null);
    }

    public function test_painel_fecha_quando_o_projeto_deixa_de_estar_concluido(): void
    {
        $projeto = $this->projetoChamado('Nosso Lar');
        $componente = Livewire::test(Publicacoes::class)->call('abrir', $projeto->id);
        $this->assertNotNull($componente->viewData('aberto'));

        $projeto->forceFill(['status' => 'em_andamento'])->saveQuietly();
        $componente->dispatch('etapas-alteradas')
            ->assertSet('projeto', '')
            ->assertViewHas('aberto', null);
    }

    public function test_quem_nao_e_citec_nao_abre_o_detalhe_pela_aba(): void
    {
        $projeto = $this->projetoChamado('Nosso Lar');
        $this->entrarComo('ana.souza@cesmac.edu.br');

        $this->get(route('publicacoes', ['projeto' => $projeto->id]))->assertForbidden();
    }

    // O nome do projeto abre o detalhe por cima da aba (href com ?projeto= e os filtros; wire:click com JS).
    public function test_nome_do_projeto_abre_o_detalhe_na_propria_aba(): void
    {
        $projeto = $this->projetoChamado('Nosso Lar');
        $quadro = $projeto->quadro;

        $this->get(route('publicacoes', ['semestre' => $quadro->id, 'q' => 'nosso']))->assertOk()
            ->assertSee('href="'.e(route('publicacoes', ['semestre' => $quadro->id, 'q' => 'nosso', 'projeto' => $projeto->id])).'"', false)
            ->assertSee('wire:click.prevent="abrir('.$projeto->id.')"', false)
            ->assertDontSee('href="'.route('projetos.show', $projeto).'"', false)
            ->assertDontSee('id="painel-publicacao"', false);
    }

    public function test_painel_mostra_o_detalhe_sem_acoes_de_edicao_e_link_para_o_quadro(): void
    {
        $projeto = $this->projetoChamado('Nosso Lar');

        $this->get(route('publicacoes', ['projeto' => $projeto->id]))->assertOk()
            ->assertSee('id="painel-publicacao"', false)
            ->assertSee('id="painel-titulo"', false)
            ->assertSee('Semestre '.$projeto->quadro->semestre)
            ->assertSee('id="status-projeto-'.$projeto->id.'"', false)
            ->assertSeeLivewire('etapas-projeto')
            ->assertSeeLivewire('hash-projeto')
            ->assertSeeLivewire('observacao-projeto')
            ->assertSeeLivewire('anexos-projeto')
            ->assertSeeLivewire('confirmacoes-cliente')
            ->assertSee('Professor/Cliente')
            ->assertSee('id="abrir-no-quadro" href="'.route('projetos.show', $projeto).'"', false)
            ->assertSee('Abrir no quadro')
            ->assertDontSee('wire:click="alternarNaoFinalizado"', false)
            ->assertDontSee('Editar projeto')
            ->assertDontSee('Excluir projeto');
    }
}
