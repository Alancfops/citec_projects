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
        $this->assertTrue($professora->podeMudarEtapa('publicacao'));

        $registro = Usuario::porEmail('marina.costa@cesmac.edu.br'); // não muda etapas do desenvolvimento
        $this->assertFalse($registro->podeMudarEtapa('requisitos'));
    }

    public function test_marcar_mudar_etapas_ja_marca_todas_e_desmarcar_a_ultima_tira_a_permissao(): void
    {
        $todas = ['ver_quadro', 'mudar_etapas', 'etapa_requisitos', 'etapa_design', 'etapa_desenvolvimento', 'etapa_validacao', 'etapa_publicacao'];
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
        $desenvolvimento = $this->etapa($projeto, 'desenvolvimento');

        $tela = Livewire::test(EtapasProjeto::class, ['projeto' => $projeto])
            ->assertSeeHtml("mudarEstado({$prototipagem->id},")
            ->assertDontSeeHtml("mudarEstado({$desenvolvimento->id},");

        $tela->call('mudarEstado', $prototipagem->id, 'em_andamento')->assertOk();
        $this->assertSame('em_andamento', $prototipagem->fresh()->estado);

        $tela->call('mudarEstado', $desenvolvimento->id, 'em_andamento')->assertForbidden();
        $this->assertSame('pendente', $desenvolvimento->fresh()->estado);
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
            ->assertSet('aviso', 'Você não tem permissão para mexer nas etapas Desenvolvimento, Validação e Publicação.');
        $this->assertNotSame('concluido', $projeto->fresh()->status);
    }

    public function test_aviso_com_uma_etapa_so(): void
    {
        $this->entrarComo('lucas.pereira@cesmac.edu.br');
        $projeto = $this->projetoNovo();

        Livewire::test(QuadroProjetos::class)->call('moverProjeto', $projeto->id, 'desenvolvimento')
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
