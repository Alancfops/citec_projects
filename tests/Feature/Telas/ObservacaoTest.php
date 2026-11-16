<?php

namespace Tests\Feature\Telas;

use App\Livewire\FormularioProjeto;
use App\Livewire\ObservacaoProjeto;
use App\Models\Projeto;
use App\Models\Usuario;
use App\Support\Cores;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;

// Observações do projeto: uma lista de recados (equipe, autor e data), o mais novo no topo. Fica na coluna
// da esquerda da janela, embaixo das Etapas, com os 3 últimos e "Ver todas". A autoria vem da conta (perfil
// e nome); ninguém edita recado, e quem escreveu (ou a equipe CITEC) remove.
class ObservacaoTest extends TestCase
{
    private function projeto(): Projeto
    {
        return $this->projetoChamado('S/N');
    }

    private function tela()
    {
        return Livewire::test(ObservacaoProjeto::class, ['projeto' => $this->projeto()]);
    }

    public function test_sem_recado_oferece_escrever(): void
    {
        $this->tela()->assertSee('Nenhuma observação')->assertSeeHtml('wire:click="escrever"')->assertSee('Novo recado');
    }

    public function test_escrever_e_salvar_um_recado(): void
    {
        $tela = $this->tela()->call('escrever')->assertSet('escrevendo', true)
            ->set('texto', "  Aguardando o logo do cliente.\nReunião dia 10.  ")
            ->call('salvar')->assertHasNoErrors()->assertSet('escrevendo', false)->assertSet('texto', '')
            ->assertDispatched('observacao-salva');

        $recado = $this->projeto()->recados()->sole();
        $this->assertSame(["Aguardando o logo do cliente.\nReunião dia 10.", 'CITEC', 'Equipe CITEC'], [$recado->texto, $recado->equipe, $recado->autor]);
        $item = $this->assertSeletor($tela->html(), "#recado-{$recado->id}", 1);
        $this->assertMatchesRegularExpression('/CITEC.*Equipe CITEC.*15\/10\/2026.*Aguardando o logo do cliente\.\s+Reunião dia 10\./su', $item->text());
    }

    public function test_recado_vazio_ou_longo_demais_nao_salva(): void
    {
        $tela = $this->tela()->call('escrever')->set('texto', '   ')->call('salvar')->assertHasErrors(['texto'])->assertSet('escrevendo', true);
        $tela->set('texto', str_repeat('a', 2001))->call('salvar')->assertHasErrors(['texto']);

        $this->assertSame(0, $this->projeto()->recados()->count());
        $this->assertSeletor($tela->html(), 'textarea[aria-invalid=true][maxlength="2000"]', 1);
    }

    public function test_cancelar_nao_salva(): void
    {
        $this->tela()->call('escrever')->set('texto', 'Rascunho')->call('cancelar')->assertSet('escrevendo', false)->assertSet('texto', '');
        $this->assertSame(0, $this->projeto()->recados()->count());
    }

    public function test_mostra_os_3_mais_novos_e_ver_todas(): void
    {
        foreach (['primeiro', 'segundo', 'terceiro', 'quarto'] as $dias => $texto) {
            Carbon::setTestNow(Carbon::create(2026, 10, 10 + $dias, 9));
            $this->projeto()->adicionarRecado($texto);
        }

        $tela = $this->tela();
        $this->assertSame(['quarto', 'terceiro', 'segundo'], $this->textos($tela->html()));
        $this->assertSeletor($tela->html(), 'button[wire\:click=verTodas]', 1, '/Ver todas \(4\)/');

        $tela->call('verTodas');
        $this->assertSame(['quarto', 'terceiro', 'segundo', 'primeiro'], $this->textos($tela->html()));
        $this->assertSeletor($tela->html(), 'button[wire\:click=verTodas]', 0);
    }

    public function test_remover_recado_com_confirmacao(): void
    {
        $fica = $this->projeto()->adicionarRecado('Fica');
        $sai = $this->projeto()->adicionarRecado('Sai');

        $tela = $this->tela()->assertDontSee('Editar');
        $botao = $this->assertSeletor($tela->html(), "#recado-{$sai->id} button[wire\\:click='remover({$sai->id})']", 1, '/Remover/');
        $this->assertSame('Remover recado?', $botao->attr('data-confirmar-titulo'));
        $this->assertNotNull($botao->attr('data-confirmar-perigo'));

        $tela->call('remover', $sai->id);

        $this->assertSame([$fica->id], $this->projeto()->recados()->pluck('id')->all());
        $this->assertSame(['Fica'], $this->textos($tela->html()));
        $this->assertSeletor($tela->html(), 'h3', 1, '/Observações \(1\)/');
    }

    // Enquanto o recado não guarda quem escreveu (vem fixo "Equipe CITEC"), só a CITEC remove.
    public function test_quem_nao_e_citec_nao_remove_recado(): void
    {
        $recado = $this->projeto()->adicionarRecado('Fica');
        $this->entrarComo('lucas.pereira@cesmac.edu.br');

        $tela = $this->tela();
        $this->assertSeletor($tela->html(), "#recado-{$recado->id} button[wire\\:click='remover({$recado->id})']", 0);
        $tela->call('remover', $recado->id);

        $this->assertNotNull($recado->fresh());
    }

    public function test_nao_remove_recado_de_outro_projeto(): void
    {
        $deOutro = $this->projetoChamado('Identifica foto')->adicionarRecado('De outro projeto');

        $this->tela()->call('remover', $deOutro->id);

        $this->assertNotNull($deOutro->fresh());
    }

    public function test_fica_embaixo_das_etapas_na_janela(): void
    {
        $projeto = $this->projeto();
        $projeto->adicionarRecado('Visível na janela');
        $html = $this->get("/?projeto={$projeto->id}")->getContent();

        // A coluna que tem as observações é a primeira da grade e traz as Etapas antes delas.
        $coluna = (new Crawler($html))->filterXPath("//section[@id='observacao-projeto-{$projeto->id}']/parent::div");
        $this->assertSame(0, $coluna->previousAll()->count());
        $this->assertMatchesRegularExpression('/Etapas.*Observações.*Visível na janela/su', $coluna->text());
    }

    public function test_novo_projeto_com_observacao_vira_o_primeiro_recado_e_editar_nao_tem_o_campo(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $tela = Livewire::test(FormularioProjeto::class, ['quadro' => $quadro]);
        $this->assertSeletor($tela->html(), 'textarea#observacao[wire\:model=observacao]', 1);
        $tela->set('nome', 'Com observação')->set('observacao', '  Anotado no cadastro ')->call('salvar')->assertHasNoErrors();

        $projeto = Projeto::where('nome', 'Com observação')->sole();
        $this->assertSame(['Anotado no cadastro'], $projeto->recados()->pluck('texto')->all());

        $edicao = Livewire::test(FormularioProjeto::class, ['quadro' => $quadro, 'projeto' => $projeto]);
        $this->assertSeletor($edicao->html(), 'textarea#observacao', 0);
        $edicao->set('nome', 'Renomeado')->call('salvar')->assertHasNoErrors();
        $this->assertSame(1, $projeto->recados()->count());
    }

    public function test_novo_projeto_sem_observacao_nao_cria_recado(): void
    {
        Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->set('nome', 'Sem observação')->set('observacao', '  ')->call('salvar')->assertHasNoErrors();
        $this->assertSame(0, Projeto::where('nome', 'Sem observação')->sole()->recados()->count());
    }

    public function test_observacao_longa_demais_no_formulario_e_erro(): void
    {
        Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->set('nome', 'X')->set('observacao', str_repeat('a', 2001))->call('salvar')->assertHasErrors(['observacao']);
        $this->assertSame(0, Projeto::where('nome', 'X')->count());
    }

    private function textos(string $html): array
    {
        return (new Crawler($html))->filter('[data-recado-texto]')->each(fn ($no) => trim($no->text()));
    }

    // --- Autoria pela conta (16/11/2026) ---

    public function test_recado_escrito_na_tela_leva_a_conta_de_quem_escreveu(): void
    {
        $this->entrarComo('lucas.pereira@cesmac.edu.br'); // Equipe de design
        $this->tela()->call('escrever')->set('texto', 'Teste Design')->call('salvar')
            ->assertSee('Equipe de design')->assertSee('Lucas Pereira')
            ->assertSeeHtml(Cores::etiqueta('verde'));

        $recado = $this->projeto()->recados()->latest('id')->first();
        $this->assertSame(['Equipe de design', 'Lucas Pereira'], [$recado->equipe, $recado->autor]);
    }

    public function test_autor_remove_o_seu_recado_e_nao_o_dos_outros(): void
    {
        $lucas = $this->entrarComo('lucas.pereira@cesmac.edu.br');
        $meu = $this->projeto()->adicionarRecado('Meu', $lucas);
        $daCitec = $this->projeto()->adicionarRecado('Da CITEC', Usuario::porEmail('citec@cesmac.edu.br'));

        $this->tela()->assertSeeHtml("remover({$meu->id})")->assertDontSeeHtml("remover({$daCitec->id})")
            ->call('remover', $daCitec->id)->call('remover', $meu->id);

        $this->assertNull($meu->fresh());
        $this->assertNotNull($daCitec->fresh());
    }

    public function test_observacao_do_projeto_novo_leva_a_conta(): void
    {
        $this->entrarComo('citec@cesmac.edu.br');
        Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->set('nome', 'Projeto com recado')->set('finalidade', 'uso_interno')->set('observacao', 'Primeiro recado')->call('salvar');

        $recado = $this->projetoChamado('Projeto com recado')->recados()->first();
        $this->assertSame(['CITEC', 'Equipe CITEC'], [$recado->equipe, $recado->autor]);
        $this->assertSame(Usuario::porEmail('citec@cesmac.edu.br')->id, $recado->usuario_id);
    }
}
