<?php

namespace Tests\Feature\Telas;

use App\Livewire\BuscaProjetos;
use App\Models\Quadro;
use Livewire\Livewire;
use Tests\TestCase;

// Menu lateral: contagem dos semestres, semestre vigente marcado, dicas na faixa estreita, busca e a conta.
// Sem a área de registro de software desde 12/2026 (guardada na branch feat/registro).
class MenuLateralTest extends TestCase
{
    private function pagina(string $url): string
    {
        $resposta = $this->get($url);
        $resposta->assertOk();

        return $resposta->getContent();
    }

    public function test_contagem_dos_semestres(): void
    {
        $semestres = $this->assertSeletor($this->pagina('/'), 'nav[aria-label=Semestres] a', 2);
        $this->assertMatchesRegularExpression('/12 projetos/', $semestres->eq(0)->text());
    }

    public function test_menu_nao_tem_a_area_de_registro(): void
    {
        $html = $this->pagina('/');

        $this->assertSeletor($html, '#menu-lateral .pendentes-registro', 0);
        $this->assertSeletor($html, '#menu-lateral [data-dica="Registro de software"]', 0);
        $this->assertStringNotContainsString('/registro', $html);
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

    public function test_busca_geral_traz_todos_os_semestres(): void
    {
        $html = Livewire::test(BuscaProjetos::class, ['quadro' => Quadro::vigente()])->html();

        $this->assertSeletor($html, '#resultados li', 16);
        $this->assertSeletor($html, 'fieldset legend', 2);
    }
}
