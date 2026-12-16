<?php

namespace Tests\Feature\Telas;

use App\Models\Projeto;
use Tests\TestCase;

// Professor/Cliente é lista, como os devs: cada tela mostra as pessoas do mesmo jeito que mostra os devs
// (nomes separados por vírgula) e o traço quando não há ninguém.
class ProfessoresTelaTest extends TestCase
{
    private function projeto(string $professores = 'Ana Souza, Bia Lima'): Projeto
    {
        return $this->quadroDoSemestre('2026.2')->projetos()->create([
            'nome' => 'App Dois Profs', 'professores_texto' => $professores, 'devs_texto' => 'Caio Reis, Duda Melo',
        ]);
    }

    private function pagina(string $url): string
    {
        $resposta = $this->get($url);
        $resposta->assertOk();

        return $resposta->getContent();
    }

    public function test_detalhe_lista_os_professores_como_os_devs(): void
    {
        $html = $this->pagina('/?projeto='.$this->projeto()->id);

        $this->assertSeletor($html, 'dt', 1, 'Professor/Cliente');
        $this->assertSeletor($html, 'dd', 1, 'Ana Souza, Bia Lima');
        $this->assertSeletor($html, 'dd', 1, 'Caio Reis, Duda Melo');
    }

    public function test_sem_professor_detalhe_e_linha_mostram_traco(): void
    {
        $projeto = $this->projeto('');

        $html = $this->pagina("/?projeto={$projeto->id}");
        $campo = $this->assertSeletor($html, 'dt', 1, 'Professor/Cliente')->closest('div');
        $this->assertSame('—', trim($campo->filter('dd')->text()));

        $linha = $this->assertSeletor($this->pagina('/?q=App+Dois+Profs'), "#linha-projeto-{$projeto->id}", 1);
        $this->assertMatchesRegularExpression('/Prof\.:\s*—/', $linha->text());
    }

    public function test_linha_da_tabela_lista_os_professores(): void
    {
        $projeto = $this->projeto();
        $linha = $this->assertSeletor($this->pagina('/?q=App+Dois+Profs'), "#linha-projeto-{$projeto->id}", 1);

        $this->assertMatchesRegularExpression('/Prof\.:\s*Ana Souza, Bia Lima/', $linha->text());
        $this->assertMatchesRegularExpression('/Dev:\s*Caio Reis, Duda Melo/', $linha->text());
    }

    public function test_cartao_completo_lista_os_professores_com_todos_no_titulo(): void
    {
        $projeto = $this->projeto();
        $html = $this->pagina('/?visao=etapas&coluna='.$projeto->etapaAtual()->nome);
        $cartao = $this->assertSeletor($html, "a#cartao-projeto-{$projeto->id}", 1);

        $professores = $cartao->filter('[data-professores]');
        $this->assertSame('Ana Souza, Bia Lima', trim($professores->text()));
        $this->assertSame('Ana Souza, Bia Lima', $professores->attr('title'));
    }

    public function test_busca_e_apresentacao_listam_os_professores(): void
    {
        $projeto = $this->projeto();

        $item = $this->assertSeletor($this->pagina(route('raiz', ['painel' => 'busca', 'busca' => 'App Dois Profs'])), '#resultados li', 1);
        $this->assertMatchesRegularExpression('/Ana Souza, Bia Lima\s*·\s*Dev: Caio Reis, Duda Melo/', $item->text());

        $mural = $this->pagina(route('quadros.apresentacao', $projeto->quadro));
        $this->assertSeletor($mural, '[data-solicitante]', null, '/^Ana Souza, Bia Lima/');
    }
}
