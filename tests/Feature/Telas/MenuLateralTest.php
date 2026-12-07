<?php

namespace Tests\Feature\Telas;

use App\Livewire\BuscaProjetos;
use App\Livewire\RegistroProjetos;
use App\Models\Quadro;
use Livewire\Livewire;
use Tests\TestCase;

// Menu lateral: contagens de cada área, pendências do registro, semestre vigente marcado, dicas na
// faixa estreita, busca também na área de registro e a prévia da conta (usuários ainda não existem).
class MenuLateralTest extends TestCase
{
    private function pagina(string $url): string
    {
        $resposta = $this->get($url);
        $resposta->assertOk();

        return $resposta->getContent();
    }

    public function test_contagem_dos_semestres_segue_a_area(): void
    {
        $desenvolvimento = $this->assertSeletor($this->pagina('/'), 'nav[aria-label=Semestres] a', 2);
        $this->assertMatchesRegularExpression('/12 projetos/', $desenvolvimento->eq(0)->text());

        $registro = $this->assertSeletor($this->pagina('/registro'), 'nav[aria-label=Semestres] a', 2);
        $this->assertMatchesRegularExpression('/2 no registro/', $registro->eq(0)->text());
        $this->assertMatchesRegularExpression('/3 no registro/', $registro->eq(1)->text());
    }

    public function test_item_do_registro_mostra_quantos_faltam_registrar_no_semestre(): void
    {
        $this->assertSeletor($this->pagina('/'), '#menu-lateral nav[aria-label=Áreas] .pendentes-registro', 1, '2');

        $this->projetoChamado('Identifica foto')->moverRegistroPara('registrado');
        $this->assertSeletor($this->pagina('/registro'), '#menu-lateral nav[aria-label=Áreas] .pendentes-registro', 1, '1');

        $this->projetoChamado('Frontend acessível p/ mulheres: formação técnica com WCAG')->moverRegistroPara('registrado');
        $this->assertSeletor($this->pagina('/'), '#menu-lateral .pendentes-registro', 0);
    }

    public function test_semestre_vigente_tem_a_bolinha(): void
    {
        $vigente = $this->assertSeletor($this->pagina(route('quadros.show', $this->quadroDoSemestre('2026.1'))), 'nav[aria-label=Semestres] a', 2)->eq(0);

        $this->assertSame(1, $vigente->filter('[data-vigente]')->count());
        $this->assertMatchesRegularExpression('/vigente/', $vigente->text());
        $this->assertSeletor($this->pagina('/'), 'nav[aria-label=Semestres] [data-vigente]', 1);
    }

    public function test_faixa_estreita_tem_dicas_no_lugar_do_title(): void
    {
        $html = $this->pagina('/');

        $this->assertSeletor($html, '#menu-lateral #dica-menu[role=tooltip]', 1);
        $this->assertSeletor($html, '#menu-lateral [data-dica="Desenvolvimento"]', 1);
        $this->assertSeletor($html, '#menu-lateral [data-dica="Registro de software"]', 1);
        $this->assertSeletor($html, '#menu-lateral [data-dica="Semestre 2026.2 (vigente)"]', 1);
        $this->assertSeletor($html, '#menu-lateral a[title], #menu-lateral button[title]', 0);
    }

    public function test_conta_no_pe_do_menu_mostra_quem_entrou_e_leva_a_usuarios_e_ao_sair(): void
    {
        $conta = $this->assertSeletor($this->pagina('/'), '#menu-lateral #conta-menu', 1);

        $this->assertMatchesRegularExpression('/Equipe CITEC.*Usuários e permissões.*Sair/s', $conta->text());
        $this->assertSame(route('usuarios'), $conta->filter('a')->eq(0)->attr('href'));
        $this->assertSame(route('sair'), $conta->filter('form[method=POST]')->attr('action'));
        $this->assertDoesNotMatchRegularExpression('/Em breve/', $conta->text());
    }

    // --- Busca na área de registro ---

    public function test_buscar_no_registro_abre_o_painel_sobre_o_registro(): void
    {
        $link = $this->assertSeletor($this->pagina('/registro'), '#menu-lateral a[wire\:click\.prevent=buscar]', 1, '/Buscar no registro/');
        $this->assertStringContainsString('/registro', $link->attr('href'));

        Livewire::test(RegistroProjetos::class)->call('buscar')->assertSet('painel', 'busca')
            ->call('fecharPainel')->assertSet('painel', '');

        $html = $this->pagina('/registro?painel=busca');
        $this->assertSeletor($html, '#painel-busca', 1);
        $this->assertSeletor($html, '#registro-linhas', 1, '/Identifica foto/');
    }

    public function test_busca_do_registro_so_traz_concluidos_e_leva_para_o_registro(): void
    {
        $quadro = Quadro::vigente();
        $foto = $this->projetoChamado('Identifica foto');
        $tela = Livewire::test(BuscaProjetos::class, ['quadro' => $quadro, 'area' => 'registro']);

        $html = $tela->html();
        $this->assertSeletor($html, '#resultados li', 5); // 2 deste semestre + 3 de 2026.1
        $this->assertSeletor($html, 'fieldset legend', 1, 'Onde buscar');
        $link = $this->assertSeletor($html, '#resultados a', null, '/Identifica foto/');
        $this->assertSame(route('quadros.registro', ['quadro' => $foto->quadro_id, 'q' => 'Identifica foto']), $link->first()->attr('href'));
        $this->assertSeletor($html, '#resultados', 1, '/Envio da documentação/');

        $tela->set('q', 'foto')->call('abrir', $foto->id)
            ->assertRedirect(route('quadros.registro', ['quadro' => $foto->quadro_id, 'q' => 'Identifica foto']));
    }

    public function test_busca_do_desenvolvimento_continua_igual(): void
    {
        $html = Livewire::test(BuscaProjetos::class, ['quadro' => Quadro::vigente()])->html();

        $this->assertSeletor($html, '#resultados li', 16);
        $this->assertSeletor($html, 'fieldset legend', 2);
    }
}
