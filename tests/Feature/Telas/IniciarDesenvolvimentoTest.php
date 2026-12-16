<?php

namespace Tests\Feature\Telas;

use App\Livewire\EtapasProjeto;
use App\Livewire\FormularioProjeto;
use App\Livewire\QuadroProjetos;
use App\Models\Etapa;
use App\Models\Projeto;
use App\Models\Usuario;
use App\Planilhas\ImportadorProjetos;
use App\Support\PreviaAcessos;
use Livewire\Livewire;
use Tests\TestCase;

// Passar para Desenvolvimento (16/12/2026): a Equipe de design, que entrega o protótipo, pode INICIAR o
// Desenvolvimento (de Pendente para Em andamento), pelo seletor da janela ou arrastando o cartão para a coluna
// Desenvolvimento (o que conclui Requisitos e Prototipagem). Não conclui, não põe em revisão nem volta o
// Desenvolvimento, e não mexe na Validação. É a permissão "iniciar_desenvolvimento", que um Personalizado também pode ter.
class IniciarDesenvolvimentoTest extends TestCase
{
    private function projetoNovo(): Projeto
    {
        return $this->quadroDoSemestre('2026.2')->projetos()->create(['nome' => 'Projeto do protótipo'])->fresh();
    }

    private function etapa(Projeto $projeto, string $nome): Etapa
    {
        return $projeto->etapas()->where('nome', $nome)->firstOrFail();
    }

    private function estados(Projeto $projeto): array
    {
        return $projeto->etapas()->get()->sortBy(fn (Etapa $etapa) => array_search($etapa->nome, Etapa::NOMES, true))
            ->pluck('estado', 'nome')->all();
    }

    private function design(): Usuario
    {
        return $this->entrarComo('lucas.pereira@cesmac.edu.br');
    }

    // --- Permissão ---

    public function test_design_tem_a_permissao_de_iniciar_o_desenvolvimento_e_ela_aparece_nos_perfis(): void
    {
        $this->assertArrayHasKey('iniciar_desenvolvimento', PreviaAcessos::PERMISSOES);
        $this->assertSame('mudar_etapas', PreviaAcessos::PERMISSOES['iniciar_desenvolvimento'][2]);
        $design = collect(PreviaAcessos::perfis())->firstWhere('id', 'design');
        $this->assertContains('iniciar_desenvolvimento', $design['permissoes']);
        $this->assertContains(PreviaAcessos::PERMISSOES['iniciar_desenvolvimento'][0], PreviaAcessos::resumo($design['permissoes'])['Gerenciador']);
    }

    public function test_so_iniciar_o_desenvolvimento_de_pendente_para_em_andamento(): void
    {
        $design = Usuario::porEmail('lucas.pereira@cesmac.edu.br');

        $this->assertFalse($design->podeMudarEtapa('desenvolvimento'), 'não muda o Desenvolvimento por inteiro');
        $this->assertTrue($design->podeMudarEtapaDe('desenvolvimento', 'pendente', 'em_andamento'));
        $this->assertFalse($design->podeMudarEtapaDe('desenvolvimento', 'pendente', 'concluida'));
        $this->assertFalse($design->podeMudarEtapaDe('desenvolvimento', 'pendente', 'em_revisao'));
        $this->assertFalse($design->podeMudarEtapaDe('desenvolvimento', 'em_andamento', 'pendente'));
        $this->assertFalse($design->podeMudarEtapaDe('desenvolvimento', 'concluida', 'em_andamento'));
        $this->assertFalse($design->podeMudarEtapaDe('validacao', 'pendente', 'em_andamento'), 'a permissão é só do Desenvolvimento');
        $this->assertTrue($design->podeMudarEtapaDe('design', 'pendente', 'concluida'));
        $this->assertSame(['desenvolvimento'], $design->etapasQueNaoPodeMudar([
            'requisitos' => ['pendente', 'concluida'], 'desenvolvimento' => ['pendente', 'concluida'],
        ]));
    }

    public function test_personalizado_com_a_permissao_tambem_inicia(): void
    {
        $conta = new Usuario(['nome' => 'Parceiro', 'email' => 'parceiro@parceiro.com.br', 'perfil' => PreviaAcessos::PERSONALIZADO,
            'permissoes' => PreviaAcessos::ajustarDependencias([], ['iniciar_desenvolvimento'])]);
        $conta->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();

        $this->assertEqualsCanonicalizing(['ver_quadro', 'mudar_etapas', 'iniciar_desenvolvimento'], $conta->permissoes);
        $this->assertTrue($conta->podeMudarEtapaDe('desenvolvimento', 'pendente', 'em_andamento'));
        $this->assertFalse((new Usuario(['perfil' => 'cliente']))->podeMudarEtapaDe('desenvolvimento', 'pendente', 'em_andamento'));
    }

    // --- Janela do projeto (seletor da etapa) ---

    public function test_design_inicia_o_desenvolvimento_pelo_seletor_e_conclui_as_anteriores(): void
    {
        $this->design();
        $projeto = $this->projetoNovo();
        $desenvolvimento = $this->etapa($projeto, 'desenvolvimento');

        $tela = Livewire::test(EtapasProjeto::class, ['projeto' => $projeto]);
        $this->assertSeletor($tela->html(), "[wire\\:click=\"mudarEstado({$desenvolvimento->id}, 'em_andamento')\"]", 1);
        $this->assertSeletor($tela->html(), "[wire\\:click=\"mudarEstado({$desenvolvimento->id}, 'concluida')\"]", 0);
        $this->assertSeletor($tela->html(), "[wire\\:click=\"mudarEstado({$desenvolvimento->id}, 'em_revisao')\"]", 0);

        $tela->call('mudarEstado', $desenvolvimento->id, 'em_andamento')->assertHasNoErrors()->assertDispatched('etapas-alteradas');

        $this->assertSame(['requisitos' => 'concluida', 'design' => 'concluida', 'desenvolvimento' => 'em_andamento', 'validacao' => 'pendente'],
            $this->estados($projeto));
        $this->assertSame('em_andamento', $projeto->fresh()->status);
    }

    public function test_design_nao_conclui_nem_poe_em_revisao_o_desenvolvimento_pendente(): void
    {
        $this->design();
        $projeto = $this->projetoNovo();
        $desenvolvimento = $this->etapa($projeto, 'desenvolvimento');

        foreach (['concluida', 'em_revisao'] as $estado) {
            $tela = Livewire::test(EtapasProjeto::class, ['projeto' => $projeto])
                ->call('mudarEstado', $desenvolvimento->id, $estado)
                ->assertHasErrors(["estado.{$desenvolvimento->id}"])->assertNotDispatched('etapas-alteradas');
            $this->assertSame('Você só pode iniciar a etapa Desenvolvimento (de Pendente para Em andamento).',
                $tela->errors()->first("estado.{$desenvolvimento->id}"));
        }

        $this->assertSame(array_fill_keys(Etapa::NOMES, 'pendente'), $this->estados($projeto));
    }

    public function test_design_nao_mexe_no_desenvolvimento_ja_iniciado(): void
    {
        $this->design();
        $projeto = $this->projetoNovo();
        $projeto->moverPara('desenvolvimento');
        $desenvolvimento = $this->etapa($projeto, 'desenvolvimento');

        Livewire::test(EtapasProjeto::class, ['projeto' => $projeto])->assertDontSeeHtml("mudarEstado({$desenvolvimento->id},");

        foreach (['pendente', 'em_revisao', 'concluida'] as $estado) {
            Livewire::test(EtapasProjeto::class, ['projeto' => $projeto])->call('mudarEstado', $desenvolvimento->id, $estado)->assertForbidden();
        }
        $this->assertSame('em_andamento', $desenvolvimento->fresh()->estado);
    }

    public function test_design_continua_sem_mexer_na_validacao(): void
    {
        $this->design();
        $projeto = $this->projetoNovo();
        $validacao = $this->etapa($projeto, 'validacao');

        Livewire::test(EtapasProjeto::class, ['projeto' => $projeto])
            ->assertDontSeeHtml("mudarEstado({$validacao->id},")
            ->call('mudarEstado', $validacao->id, 'em_andamento')->assertForbidden();
    }

    // --- Kanban ---

    public function test_design_arrasta_para_a_coluna_desenvolvimento(): void
    {
        $this->design();
        $projeto = $this->projetoNovo();

        Livewire::test(QuadroProjetos::class)->call('moverProjeto', $projeto->id, 'desenvolvimento')->assertSet('aviso', '');

        $this->assertSame(['requisitos' => 'concluida', 'design' => 'concluida', 'desenvolvimento' => 'em_andamento', 'validacao' => 'pendente'],
            $this->estados($projeto));
    }

    public function test_design_nao_arrasta_de_volta_do_desenvolvimento_nem_para_validacao(): void
    {
        $this->design();
        $projeto = $this->projetoNovo();
        $projeto->moverPara('desenvolvimento');
        $antes = $this->estados($projeto);

        Livewire::test(QuadroProjetos::class)->call('moverProjeto', $projeto->id, 'design')
            ->assertSet('aviso', 'Você não tem permissão para mexer na etapa Desenvolvimento.');
        Livewire::test(QuadroProjetos::class)->call('moverProjeto', $projeto->id, 'validacao')
            ->assertSet('aviso', 'Você não tem permissão para mexer nas etapas Desenvolvimento e Validação.');

        $this->assertSame($antes, $this->estados($projeto));
    }

    public function test_design_nao_traz_de_volta_ao_desenvolvimento_projeto_em_validacao(): void
    {
        $this->design();
        $projeto = $this->projetoNovo();
        $projeto->moverPara('validacao');

        Livewire::test(QuadroProjetos::class)->call('moverProjeto', $projeto->id, 'desenvolvimento')
            ->assertSet('aviso', 'Você não tem permissão para mexer nas etapas Desenvolvimento e Validação.');
        $this->assertSame('concluida', $this->etapa($projeto, 'desenvolvimento')->estado);
    }

    // --- Criar e importar já no Desenvolvimento seguem a mesma regra (nascem pendentes) ---

    public function test_criar_ou_importar_ja_no_desenvolvimento_vale_como_iniciar(): void
    {
        $conta = new Usuario(['nome' => 'Parceiro', 'email' => 'parceiro@parceiro.com.br', 'perfil' => PreviaAcessos::PERSONALIZADO,
            'permissoes' => PreviaAcessos::ajustarDependencias([], ['etapa_requisitos', 'etapa_design', 'iniciar_desenvolvimento', 'editar_projetos'])]);
        $conta->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();
        $this->entrarComo('parceiro@parceiro.com.br');
        $quadro = $this->quadroDoSemestre('2026.2');

        Livewire::test(FormularioProjeto::class, ['quadro' => $quadro, 'etapa' => 'desenvolvimento'])
            ->set('nome', 'Já no dev')->call('salvar')->assertHasNoErrors();
        $this->assertSame('em_andamento', $this->etapa(Projeto::where('nome', 'Já no dev')->sole(), 'desenvolvimento')->estado);

        $importador = new ImportadorProjetos;
        $this->assertSame([], $importador->recusasPorPermissao(['etapas' => ['requisitos' => 'concluida', 'design' => 'concluida', 'desenvolvimento' => 'em_andamento']], $conta));
        $this->assertSame(['Etapas: você não tem permissão para mexer na etapa Desenvolvimento'],
            $importador->recusasPorPermissao(['etapas' => ['desenvolvimento' => 'concluida']], $conta));

        Livewire::test(FormularioProjeto::class, ['quadro' => $quadro, 'etapa' => 'validacao'])
            ->set('nome', 'Já na validação')->call('salvar')->assertHasErrors('etapa');
    }

    // --- A professora de TCC continua mudando todas as etapas ---

    public function test_professora_de_tcc_continua_mudando_todas_as_etapas(): void
    {
        $professora = $this->entrarComo('ana.souza@cesmac.edu.br');
        foreach (Etapa::NOMES as $nome) {
            $this->assertTrue($professora->podeMudarEtapa($nome), $nome);
        }
        $projeto = $this->projetoNovo();
        $projeto->moverPara('validacao');

        Livewire::test(EtapasProjeto::class, ['projeto' => $projeto])
            ->call('mudarEstado', $this->etapa($projeto, 'desenvolvimento')->id, 'em_revisao')->assertHasNoErrors();
        $this->assertSame(['requisitos' => 'concluida', 'design' => 'concluida', 'desenvolvimento' => 'em_revisao', 'validacao' => 'em_andamento'],
            $this->estados($projeto));

        Livewire::test(QuadroProjetos::class)->call('moverProjeto', $projeto->id, 'requisitos')->assertSet('aviso', '');
        Livewire::test(QuadroProjetos::class)->call('moverProjeto', $projeto->id, 'concluido')->assertSet('aviso', '');
        $this->assertSame('concluido', $projeto->fresh()->status);
    }
}
