<?php

namespace Tests\Feature\Telas;

use App\Livewire\EtapasProjeto;
use App\Livewire\QuadroProjetos;
use App\Models\Etapa;
use App\Models\Projeto;
use App\Models\Usuario;
use App\Support\PreviaAcessos;
use Livewire\Livewire;
use Tests\TestCase;

// Etapas por equipe (16/11/2026): "Mudar etapas" tem a lista das etapas que o perfil pode mudar. A Equipe de
// design mexe só em Requisitos e Prototipagem. No kanban todos arrastam, mas o movimento que mexeria numa
// etapa fora da lista não acontece e explica o motivo.
class PermissaoEtapasTest extends TestCase
{
    private function projetoNovo(): Projeto
    {
        return $this->quadroDoSemestre('2026.2')->projetos()->create(['nome' => 'Projeto das etapas'])->fresh();
    }

    private function etapa(Projeto $projeto, string $nome)
    {
        return $projeto->etapas()->where('nome', $nome)->firstOrFail();
    }

    public function test_cada_perfil_muda_as_suas_etapas(): void
    {
        $design = Usuario::porEmail('lucas.pereira@cesmac.edu.br');
        $this->assertTrue($design->podeMudarEtapa('requisitos'));
        $this->assertTrue($design->podeMudarEtapa('design'));
        $this->assertFalse($design->podeMudarEtapa('desenvolvimento'));

        $professora = Usuario::porEmail('ana.souza@cesmac.edu.br');
        $this->assertTrue($professora->podeMudarEtapa('validacao'));
        $this->assertFalse($professora->podeMudarEtapa('publicacao'), 'a etapa Publicação saiu em 14/12/2026');

        $cliente = new Usuario(['perfil' => 'cliente']); // não muda etapas
        $this->assertFalse($cliente->podeMudarEtapa('requisitos'));
    }

    public function test_marcar_mudar_etapas_ja_marca_todas_e_desmarcar_a_ultima_tira_a_permissao(): void
    {
        $todas = ['ver_quadro', 'mudar_etapas', 'etapa_requisitos', 'etapa_design', 'etapa_desenvolvimento', 'etapa_validacao'];
        $this->assertEqualsCanonicalizing($todas, PreviaAcessos::ajustarDependencias(['ver_quadro'], ['ver_quadro', 'mudar_etapas']));

        $this->assertEqualsCanonicalizing(['ver_quadro'],
            PreviaAcessos::ajustarDependencias(['ver_quadro', 'mudar_etapas', 'etapa_design'], ['ver_quadro', 'mudar_etapas']));

        // Marcar uma etapa liga o "Mudar etapas" (e o ver quadro) sem marcar as outras.
        $this->assertEqualsCanonicalizing(['ver_quadro', 'mudar_etapas', 'etapa_design'], PreviaAcessos::ajustarDependencias([], ['etapa_design']));
    }

    public function test_painel_so_deixa_mudar_as_etapas_da_equipe(): void
    {
        $this->entrarComo('lucas.pereira@cesmac.edu.br');
        $projeto = $this->projetoNovo();
        $prototipagem = $this->etapa($projeto, 'design');
        $validacao = $this->etapa($projeto, 'validacao'); // o Desenvolvimento ela só inicia (IniciarDesenvolvimentoTest)

        $tela = Livewire::test(EtapasProjeto::class, ['projeto' => $projeto])
            ->assertSeeHtml("mudarEstado({$prototipagem->id},")
            ->assertDontSeeHtml("mudarEstado({$validacao->id},");

        $tela->call('mudarEstado', $prototipagem->id, 'em_andamento')->assertOk();
        $this->assertSame('em_andamento', $prototipagem->fresh()->estado);

        $tela->call('mudarEstado', $validacao->id, 'em_andamento')->assertForbidden();
        $this->assertSame('pendente', $validacao->fresh()->estado);
    }

    // A cascata da janela (concluir as anteriores, reabrir as seguintes) também pede permissão em cada etapa alterada.
    public function test_painel_nao_muda_se_a_cascata_mexeria_em_etapa_fora_da_equipe(): void
    {
        $so = new Usuario(['nome' => 'Só desenvolvimento', 'email' => 'so.dev@parceiro.com.br', 'perfil' => PreviaAcessos::PERSONALIZADO,
            'permissoes' => ['ver_quadro', 'mudar_etapas', 'etapa_desenvolvimento']]);
        $so->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();
        $this->entrarComo('so.dev@parceiro.com.br');
        $projeto = $this->projetoNovo();
        $desenvolvimento = $this->etapa($projeto, 'desenvolvimento');

        $tela = Livewire::test(EtapasProjeto::class, ['projeto' => $projeto])
            ->call('mudarEstado', $desenvolvimento->id, 'em_revisao')
            ->assertHasErrors(["estado.{$desenvolvimento->id}"])->assertNotDispatched('etapas-alteradas');

        $this->assertSame('Você não tem permissão para mexer nas etapas Requisitos e Prototipagem, que essa mudança também alteraria.',
            $tela->errors()->first("estado.{$desenvolvimento->id}"));
        foreach ($projeto->etapas()->get() as $etapa) {
            $this->assertSame('pendente', $etapa->estado, $etapa->nome);
        }
    }

    public function test_painel_avisa_com_uma_etapa_so_na_cascata(): void
    {
        $this->entrarComo('lucas.pereira@cesmac.edu.br');
        $projeto = $this->projetoNovo();
        $projeto->moverPara('validacao'); // Desenvolvimento concluída
        $prototipagem = $this->etapa($projeto, 'design');

        $tela = Livewire::test(EtapasProjeto::class, ['projeto' => $projeto])->call('mudarEstado', $prototipagem->id, 'em_revisao');

        $this->assertSame('Você não tem permissão para mexer na etapa Desenvolvimento, que essa mudança também alteraria.',
            $tela->errors()->first("estado.{$prototipagem->id}"));
        $this->assertSame('concluida', $prototipagem->fresh()->estado);
        $this->assertSame('concluida', $this->etapa($projeto, 'desenvolvimento')->estado);
    }

    public function test_painel_muda_quando_a_cascata_fica_nas_etapas_da_equipe(): void
    {
        $this->entrarComo('lucas.pereira@cesmac.edu.br');
        $projeto = $this->projetoNovo();

        Livewire::test(EtapasProjeto::class, ['projeto' => $projeto])
            ->call('mudarEstado', $this->etapa($projeto, 'design')->id, 'em_revisao')
            ->assertHasNoErrors()->assertDispatched('etapas-alteradas');

        $this->assertSame('concluida', $this->etapa($projeto, 'requisitos')->estado);
        $this->assertSame('em_revisao', $this->etapa($projeto, 'design')->estado);
    }

    public function test_arrastar_dentro_das_etapas_da_equipe_move(): void
    {
        $this->entrarComo('lucas.pereira@cesmac.edu.br');
        $projeto = $this->projetoNovo();

        Livewire::test(QuadroProjetos::class)->call('moverProjeto', $projeto->id, 'design')->assertSet('aviso', '');

        $this->assertSame('concluida', $this->etapa($projeto, 'requisitos')->estado);
        $this->assertSame('em_andamento', $this->etapa($projeto, 'design')->estado);
    }

    public function test_arrastar_para_fora_das_etapas_da_equipe_avisa_e_nao_move(): void
    {
        $this->entrarComo('lucas.pereira@cesmac.edu.br');
        $projeto = $this->projetoNovo();

        Livewire::test(QuadroProjetos::class)->call('moverProjeto', $projeto->id, 'validacao')
            ->assertSet('aviso', 'Você não tem permissão para mexer nas etapas Desenvolvimento e Validação.');

        foreach ($projeto->etapas()->get() as $etapa) {
            $this->assertSame('pendente', $etapa->estado, $etapa->nome);
        }
    }

    public function test_arrastar_para_concluidos_pede_todas_as_etapas(): void
    {
        $this->entrarComo('lucas.pereira@cesmac.edu.br');
        $projeto = $this->projetoNovo();

        Livewire::test(QuadroProjetos::class)->call('moverProjeto', $projeto->id, 'concluido')
            ->assertSet('aviso', 'Você não tem permissão para mexer nas etapas Desenvolvimento e Validação.');
        $this->assertNotSame('concluido', $projeto->fresh()->status);
    }

    // Sem a Publicação (14/12/2026), a última etapa é a Validação: quem mexe nela conclui o projeto.
    private function equipeDeValidacao(): void
    {
        $conta = new Usuario(['nome' => 'Validação', 'email' => 'valida@parceiro.com.br', 'perfil' => PreviaAcessos::PERSONALIZADO,
            'permissoes' => ['ver_quadro', 'mudar_etapas', 'etapa_validacao']]);
        $conta->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();
        $this->entrarComo('valida@parceiro.com.br');
    }

    public function test_quem_muda_a_validacao_conclui_pelo_kanban(): void
    {
        $projeto = $this->projetoNovo();
        $projeto->moverPara('validacao');
        $this->equipeDeValidacao();

        Livewire::test(QuadroProjetos::class)->call('moverProjeto', $projeto->id, 'concluido')->assertSet('aviso', '');

        $this->assertSame('concluido', $projeto->fresh()->status);
    }

    public function test_quem_muda_a_validacao_conclui_pela_janela(): void
    {
        $projeto = $this->projetoNovo();
        $projeto->moverPara('validacao');
        $this->equipeDeValidacao();

        Livewire::test(EtapasProjeto::class, ['projeto' => $projeto])
            ->call('mudarEstado', $this->etapa($projeto, 'validacao')->id, 'concluida')
            ->assertHasNoErrors()->assertDispatched('etapas-alteradas');

        $this->assertSame('concluido', $projeto->fresh()->status);
    }

    public function test_aviso_com_uma_etapa_so(): void
    {
        $this->entrarComo('lucas.pereira@cesmac.edu.br');
        $projeto = $this->projetoNovo();
        $projeto->moverPara('desenvolvimento'); // voltar para Prototipagem reabriria o Desenvolvimento

        Livewire::test(QuadroProjetos::class)->call('moverProjeto', $projeto->id, 'design')
            ->assertSet('aviso', 'Você não tem permissão para mexer na etapa Desenvolvimento.');
    }

    public function test_personalizado_que_ja_mudava_etapas_continua_com_todas(): void
    {
        $antigo = new Usuario(['nome' => 'Antigo', 'email' => 'antigo@parceiro.com.br', 'perfil' => PreviaAcessos::PERSONALIZADO, 'permissoes' => ['ver_quadro', 'mudar_etapas']]);
        $antigo->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();
        $semEtapas = new Usuario(['nome' => 'Só vê', 'email' => 'so.ve@parceiro.com.br', 'perfil' => PreviaAcessos::PERSONALIZADO, 'permissoes' => ['ver_quadro']]);
        $semEtapas->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();

        (require database_path('migrations/2026_11_16_110000_etapas_no_mudar_etapas_dos_personalizados.php'))->up();

        foreach (Etapa::NOMES as $etapa) {
            $this->assertTrue($antigo->fresh()->podeMudarEtapa($etapa), $etapa);
        }
        $this->assertSame(['ver_quadro'], $semEtapas->fresh()->permissoes);
    }
}
