<?php

namespace Tests\Feature\Telas;

use App\Livewire\PainelDados;
use App\Models\Quadro;
use App\Models\Usuario;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

// Painel de dados: números do sistema em gráficos, por ora só para a CITEC (sem o registro de software).
// Testes de fumaça: acesso e as contagens principais com os dados de exemplo (2026.1 e 2026.2, vigente 2026.2).
class PainelDadosTest extends TestCase
{
    public function test_so_o_perfil_citec_abre_o_painel(): void
    {
        $this->get(route('painel-dados'))->assertOk();
        $this->assertTrue(Gate::forUser(Usuario::porEmail('citec@cesmac.edu.br'))->allows('ver_painel_dados'));

        $this->entrarComo('ana.souza@cesmac.edu.br');
        $this->get(route('painel-dados'))->assertForbidden();
        $this->assertTrue(Gate::denies('ver_painel_dados'));

        $this->sairDaConta();
        $this->get(route('painel-dados'))->assertRedirect(route('login'));
    }

    public function test_contagens_principais_de_todos_os_semestres(): void
    {
        $this->projetoChamado('Dea+')->forceFill(['curso_setor_solicitante' => ' mpps '])->save();

        $componente = Livewire::test(PainelDados::class);
        $numeros = $componente->viewData('numeros');

        $this->assertSame(16, $numeros['total']);
        $this->assertSame(2, $numeros['semestres']);
        $this->assertSame(['em_andamento' => 4, 'concluido' => 5, 'nao_finalizado' => 2, 'nao_iniciado' => 5],
            array_column($numeros['status'], 'total', 'chave'));
        $this->assertSame(5, $numeros['concluidos']);
        $this->assertSame(31, $numeros['percentualConcluidos']);

        $this->assertArrayNotHasKey('registro', $numeros);

        // MPPS e " mpps " viram uma área só; o resto além das 6 maiores vai para "Outros".
        $this->assertSame(['rotulo' => 'Sistemas de Informação', 'total' => 3, 'outros' => false], $numeros['areas'][0]);
        $this->assertContains(['rotulo' => 'MPPS', 'total' => 2, 'outros' => false], $numeros['areas']);
        $this->assertSame(['rotulo' => 'Outros (5 áreas)', 'total' => 5, 'outros' => true], $numeros['areas'][6]);

        $this->assertSame(['tcc' => 6, 'mestrado' => 1, 'doutorado' => 0, 'pos_graduacao' => 1, 'psic' => 0, 'uso_interno' => 4, 'outro' => 1, 'nenhuma' => 3],
            array_column($numeros['finalidades'], 'total', 'chave'));

        $this->assertSame([['semestre' => '2026.1', 'total' => 4, 'concluidos' => 3], ['semestre' => '2026.2', 'total' => 12, 'concluidos' => 2]],
            $numeros['porSemestre']);
        $this->assertSame([['semestre' => '2026.1', 'percentual' => 75]], $numeros['taxaConclusao']);
        $this->assertSame('2026.2', $numeros['semestreForaDaTaxa']);

        $semestres = $componente->viewData('semestres');
        $this->assertSame(['2026.2', '2026.1'], array_column($semestres, 'semestre'));
        $this->assertSame([true, false], array_column($semestres, 'vigente'));
    }

    public function test_filtro_de_semestre(): void
    {
        $quadro = $this->quadroDoSemestre('2026.1');

        $numeros = Livewire::withQueryParams(['semestre' => (string) $quadro->id])->test(PainelDados::class)->viewData('numeros');

        $this->assertSame(4, $numeros['total']);
        $this->assertSame(1, $numeros['semestres']);
        $this->assertSame(3, $numeros['concluidos']);
        // O gráfico por semestre ignora o filtro.
        $this->assertCount(2, $numeros['porSemestre']);
    }

    // Vigente ainda sem projetos: fica fora do gráfico por semestre, então não há nota de exclusão da taxa.
    public function test_vigente_vazio_nao_gera_nota_na_taxa(): void
    {
        $this->quadroDoSemestre('2026.2')->projetos()->delete();

        $numeros = Livewire::test(PainelDados::class)->viewData('numeros');

        $this->assertSame([['semestre' => '2026.1', 'percentual' => 75]], $numeros['taxaConclusao']);
        $this->assertNull($numeros['semestreForaDaTaxa']);
    }

    public function test_semestre_invalido_mostra_todos(): void
    {
        foreach (['abc', '999999'] as $semestre) {
            $this->assertSame(16, Livewire::test(PainelDados::class, ['semestre' => $semestre])->viewData('numeros')['total']);
        }
    }

    public function test_item_do_menu_lateral_so_para_quem_ve_o_painel(): void
    {
        $this->assertSeletor($this->get('/')->getContent(), '#menu-lateral nav[aria-label=Áreas] a#link-painel-dados[data-dica="Painel de dados"]', 1);

        $this->entrarComo('ana.souza@cesmac.edu.br');
        $this->assertSeletor($this->get('/')->getContent(), '#link-painel-dados', 0);
    }

    public function test_tela_tem_os_cartoes_e_os_graficos(): void
    {
        $html = $this->get(route('painel-dados'))->getContent();

        $this->assertSeletor($html, '#link-painel-dados[aria-current=page]', 1);
        foreach (['Situação dos projetos', 'Projetos por área solicitante', 'Projetos por semestre', 'Finalidade', 'Taxa de conclusão por semestre'] as $titulo) {
            $this->assertSeletor($html, '#painel-dados section h2', 1, $titulo);
        }
        $this->assertSeletor($html, '#titulo-registro', 0);
        $this->assertSeletor($html, '#painel-dados [x-data^="grafico("] canvas[role=img]', 5);
        // Todos os gráficos, menos a rosca, são de barras (com o número na ponta de cada barra, em graficos.js).
        $this->assertSame(0, substr_count($html, '\\u0022tipo\\u0022:\\u0022linha\\u0022'));
        $this->assertSame(4, substr_count($html, '\\u0022tipo\\u0022:\\u0022barras\\u0022'));
        $this->assertSeletor($html, '#nota-taxa', 1, 'O 2026.2 ainda está em andamento e entra no gráfico quando acabar, em 31/12.');
        $this->assertSeletor($html, '#painel-vazio', 0);
    }

    public function test_filtro_de_semestre_usa_a_lista_de_selecao_do_sistema(): void
    {
        $html = $this->get(route('painel-dados'))->getContent();

        $this->assertSeletor($html, 'select', 0);
        $this->assertSeletor($html, 'label[for=filtro-semestre]', 1, 'Semestre');
        $this->assertSeletor($html, 'button#filtro-semestre[aria-haspopup=listbox]', 1, 'Todos os semestres');
        $this->assertSeletor($html, '#filtro-semestre-opcoes [role=option]', 3);
        $this->assertSeletor($html, '#filtro-semestre-opcoes [role=option][aria-selected=true][data-valor=""]', 1, 'Todos os semestres');

        $quadro = $this->quadroDoSemestre('2026.2');
        $this->assertSeletor($html, "#filtro-semestre-opcoes [role=option][data-valor=\"{$quadro->id}\"][wire\\:click=\"\$set('semestre', '{$quadro->id}')\"]", 1, '2026.2 (vigente)');

        $filtrado = $this->get(route('painel-dados', ['semestre' => $quadro->id]))->getContent();
        $this->assertSeletor($filtrado, 'button#filtro-semestre', 1, '2026.2 (vigente)');
        $this->assertSeletor($filtrado, "#filtro-semestre-opcoes [aria-selected=true][data-valor=\"{$quadro->id}\"]", 1);
    }

    public function test_semestre_sem_projetos_mostra_estado_vazio(): void
    {
        $vazio = Quadro::create(['semestre' => '2027.1']);

        $html = $this->get(route('painel-dados', ['semestre' => $vazio->id]))->getContent();

        $this->assertSeletor($html, '#painel-vazio h2', 1, 'Nenhum projeto em 2027.1');
        $this->assertSeletor($html, '#painel-dados canvas', 0);
        // Sem projetos não há o que exportar; o filtro continua.
        $this->assertSeletor($html, '[id^=exportar-painel-]', 0);
        $this->assertSeletor($html, 'button#filtro-semestre', 1);
    }

    public function test_botoes_de_exportar_levam_o_filtro_da_tela(): void
    {
        $html = $this->get(route('painel-dados'))->getContent();
        $this->assertSeletor($html, 'a#exportar-painel-xlsx[href="'.route('painel-dados.exportar', ['formato' => 'xlsx']).'"]', 1, 'Excel');
        $this->assertSeletor($html, 'a#exportar-painel-pdf[href="'.route('painel-dados.exportar', ['formato' => 'pdf']).'"]', 1, 'PDF');

        // Trocar o filtro na tela (#[Url]) troca o ?semestre= dos links.
        $quadro = $this->quadroDoSemestre('2026.1');
        $filtrado = Livewire::test(PainelDados::class)->set('semestre', (string) $quadro->id)->html();
        foreach (['xlsx', 'pdf'] as $formato) {
            $this->assertSeletor($filtrado, "a#exportar-painel-{$formato}[href=\"".route('painel-dados.exportar', ['formato' => $formato, 'semestre' => $quadro->id]).'"]', 1);
        }

        // Filtro inexistente vale todos: o link sai sem ?semestre=.
        $invalido = $this->get(route('painel-dados', ['semestre' => '999999']))->getContent();
        $this->assertSeletor($invalido, 'a#exportar-painel-pdf[href="'.route('painel-dados.exportar', ['formato' => 'pdf']).'"]', 1);
    }

    public function test_sem_semestre_vigente_no_grafico_nao_ha_nota(): void
    {
        $this->quadroDoSemestre('2026.2')->projetos()->delete();

        $this->assertSeletor($this->get(route('painel-dados'))->getContent(), '#nota-taxa', 0);
    }
}
