<?php

namespace Tests\Feature\Telas;

use App\Livewire\RegistroProjetos;
use App\Models\Projeto;
use App\Models\Quadro;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

// Área "Acompanhar publicação": os projetos concluídos do semestre no registro de software, em tabela
// ou em colunas pela etapa do registro (arrastáveis), como o quadro de desenvolvimento.
class RegistroTest extends TestCase
{
    private function pagina(string $url = '/registro'): string
    {
        $resposta = $this->get($url);
        $resposta->assertOk();

        return $resposta->getContent();
    }

    private function coluna(string $html, string $chave)
    {
        return $this->assertSeletor($html, "[data-coluna-registro={$chave}]", 1);
    }

    public function test_tabela_mostra_so_os_concluidos_do_semestre_vigente(): void
    {
        $html = $this->pagina();

        $this->assertSeletor($html, 'h1', 1, 'Semestre 2026.2');
        $this->assertSeletor($html, '#resumo-registro', 1, '/2 projetos no registro\s*·\s*0 registrados/');
        $linhas = $this->assertSeletor($html, '#registro-linhas [data-linha-registro]', 2);
        $this->assertMatchesRegularExpression('/Frontend acessível/', $linhas->eq(0)->text());
        $this->assertMatchesRegularExpression('/Identifica foto/', $linhas->eq(1)->text());
        $this->assertSeletor($html, '#registro-linhas', 1, '/Envio da documentação/');
    }

    public function test_outro_semestre_pelo_endereco_do_quadro(): void
    {
        $antigo = $this->quadroDoSemestre('2026.1');

        $html = $this->pagina(route('quadros.registro', $antigo));

        $this->assertSeletor($html, 'h1', 1, 'Semestre 2026.1');
        $this->assertSeletor($html, '#registro-linhas [data-linha-registro]', 3);
    }

    public function test_nome_do_projeto_abre_a_janela_sobre_o_proprio_registro(): void
    {
        $foto = $this->projetoChamado('Identifica foto');

        $link = $this->assertSeletor($this->pagina('/registro?etapa=envio_documentacao'), "#linha-registro-{$foto->id} a", 1, '/Identifica foto/');
        $this->assertSame(route('quadros.registro', ['quadro' => $foto->quadro_id, 'etapa' => 'envio_documentacao', 'projeto' => $foto->id]), $link->attr('href'));
        $this->assertSame("abrir({$foto->id})", $link->attr('wire:click.prevent'));

        $cartao = $this->assertSeletor($this->pagina('/registro?visao=etapas'), "#cartao-registro-{$foto->id}", 1);
        $this->assertSame("abrir({$foto->id})", $cartao->attr('wire:click.prevent'));

        // Pelo endereço: a janela abre e o registro continua de fundo.
        $html = $this->pagina("/registro?projeto={$foto->id}");
        $this->assertSeletor($html, '#painel-titulo', 1, '/Identifica foto/');
        $this->assertSeletor($html, '#registro-linhas [data-linha-registro]', 2);
        $this->assertSeletor($html, '#registro-software', 1);
    }

    public function test_janela_do_projeto_no_registro_fecha_edita_e_exclui_sem_sair_dele(): void
    {
        $foto = $this->projetoChamado('Identifica foto');

        $tela = Livewire::test(RegistroProjetos::class)->set('etapa', 'envio_documentacao')->call('abrir', $foto->id);
        $this->assertSame($foto->id, $tela->get('projeto'));
        $this->assertSeletor($tela->html(), '#painel-titulo', 1, '/Identifica foto/');

        // Fechar mantém o filtro do registro.
        $tela->call('fecharPainel');
        $this->assertNull($tela->get('projeto'));
        $this->assertSame('envio_documentacao', $tela->get('etapa'));
        $this->assertSeletor($tela->html(), '#painel-titulo', 0);

        $tela->call('abrir', $foto->id)->call('editar');
        $this->assertSame('editar', $tela->get('painel'));
        $this->assertSeletor($tela->html(), '#painel-titulo', 1, '/Editar projeto/');
        $tela->dispatch('projeto-salvo', id: $foto->id);
        $this->assertSame('', $tela->get('painel'));
        $this->assertSame($foto->id, $tela->get('projeto'));

        $tela->call('excluir');
        $this->assertNull(Projeto::find($foto->id));
        $this->assertNull($tela->get('projeto'));
        $this->assertSeletor($tela->html(), '[role=status]', 1, '/Projeto “Identifica foto” excluído/');
    }

    public function test_janela_do_registro_so_abre_projeto_do_semestre(): void
    {
        $deOutro = $this->quadroDoSemestre('2026.1')->projetos()->firstOrFail();

        $tela = Livewire::test(RegistroProjetos::class)->call('abrir', $deOutro->id);

        $this->assertNull($tela->get('projeto'));
        $this->assertSeletor($this->pagina("/registro?projeto={$deOutro->id}"), '#painel-titulo', 0);
    }

    public function test_etapa_escolhida_na_tabela_move_o_projeto_no_registro(): void
    {
        $foto = $this->projetoChamado('Identifica foto');
        $opcoes = $this->assertSeletor($this->pagina(), "#linha-registro-{$foto->id} [role=listbox] [role=option]", 5);
        $this->assertSame(Projeto::ETAPAS_REGISTRO, $opcoes->each(fn ($opcao) => $opcao->attr('data-valor')));
        $this->assertSame("moverRegistro({$foto->id}, 'confirmacao_inpi')", $opcoes->eq(2)->attr('wire:click'));

        $tela = Livewire::test(RegistroProjetos::class)->call('moverRegistro', $foto->id, 'confirmacao_inpi');

        $this->assertSame('confirmacao_inpi', $foto->fresh()->etapa_registro);
        $this->assertSeletor($tela->html(), "#linha-registro-{$foto->id} [role=option][aria-selected=true]", 1, '/Confirmação INPI/');
        $this->assertSeletor($tela->html(), "#etapa-registro-{$foto->id}", 1, '/Confirmação INPI/');
    }

    public function test_filtro_por_etapa_com_contagens(): void
    {
        $this->projetoChamado('Identifica foto')->moverRegistroPara('registrado');

        $html = $this->pagina();
        $this->assertSeletor($html, '#resumo-registro', 1, '/2 projetos no registro\s*·\s*1 registrado/');
        $this->assertSeletor($html, '#contador_registro_todas', 1, '2');
        $this->assertSeletor($html, '#contador_registro_envio_documentacao', 1, '1');
        $this->assertSeletor($html, '#contador_registro_registrado', 1, '1');

        $filtrado = $this->pagina('/registro?etapa=registrado');
        $this->assertSeletor($filtrado, '#registro-linhas [data-linha-registro]', 1, '/Identifica foto/');

        Livewire::test(RegistroProjetos::class)->set('etapa', 'envio_documentacao')
            ->assertSee('Frontend acessível')->assertDontSee('Identifica foto');
    }

    public function test_busca_no_registro(): void
    {
        $html = $this->pagina('/registro?q=foto');

        $this->assertSeletor($html, '#registro-linhas [data-linha-registro]', 1, '/Identifica foto/');
    }

    public function test_semestre_sem_concluidos_mostra_aviso(): void
    {
        $quadro = Quadro::create(['semestre' => '2027.1']);

        $html = $this->pagina(route('quadros.registro', $quadro));

        $this->assertSeletor($html, '#registro-vazio', 1, '/Nenhum projeto concluído neste semestre ainda/');
    }

    // --- Visão "Etapas" ---

    public function test_uma_coluna_por_etapa_do_registro(): void
    {
        $foto = $this->projetoChamado('Identifica foto');
        $foto->moverRegistroPara('analise_inpi');

        $html = $this->pagina('/registro?visao=etapas');

        $colunas = $this->assertSeletor($html, '[data-coluna-registro]', 5);
        $this->assertSame(Projeto::ETAPAS_REGISTRO, $colunas->each(fn ($coluna) => $coluna->attr('data-coluna-registro')));
        $this->assertSame(1, $this->coluna($html, 'analise_inpi')->filter("#cartao-registro-{$foto->id}")->count());
        $this->assertSame('1', trim($this->coluna($html, 'envio_documentacao')->filter('.contagem')->text()));
        $this->assertStringContainsString('Nenhum projeto nesta etapa', $this->coluna($html, 'confirmacao_inpi')->text());
        $this->assertSeletor($html, '#registro-linhas', 0);
    }

    public function test_cartao_compacto_e_titulo_da_etapa_expande_a_coluna(): void
    {
        $foto = $this->projetoChamado('Identifica foto');
        $foto->moverRegistroPara('analise_inpi');

        $html = $this->pagina('/registro?visao=etapas');
        $cartao = $this->assertSeletor($html, "#cartao-registro-{$foto->id}", 1);
        $this->assertSame(5, $cartao->filter('[data-etapa-registro]')->count());
        $this->assertStringNotContainsString('Etapa 4 de 5', $cartao->text());
        $this->assertStringNotContainsString('Devs:', $cartao->text());
        $link = $this->coluna($html, 'analise_inpi')->filter('a[data-expandir-coluna]');
        $this->assertSame("expandirColuna('analise_inpi')", $link->attr('wire:click.prevent'));
        $this->assertStringContainsString('coluna=analise_inpi', $link->attr('href'));

        $html = $this->pagina('/registro?visao=etapas&coluna=analise_inpi');
        $this->assertSeletor($html, '[data-coluna-registro]', 1);
        $this->assertSame(5, $this->coluna($html, 'analise_inpi')->filter("#cartao-registro-{$foto->id} [data-etapa-registro]")->count());
        $this->assertSeletor($html, 'a[data-aba-coluna]', 5);
        $this->assertSeletor($html, 'a#voltar-quadro', 1);
        $this->assertSeletor($this->pagina('/registro?visao=etapas&coluna=outra'), '[data-coluna-registro]', 5);

        Livewire::withQueryParams(['visao' => 'etapas'])->test(RegistroProjetos::class)
            ->call('expandirColuna', 'confirmacao_inpi')->assertSet('coluna', 'confirmacao_inpi')
            ->call('expandirColuna', 'outra')->assertSet('coluna', 'confirmacao_inpi')
            ->call('mudarVisao', 'tabela')->assertSet('coluna', '');
    }

    public function test_arrastar_cartao_move_o_projeto_e_ignora_o_que_nao_e_do_registro(): void
    {
        $foto = $this->projetoChamado('Identifica foto');
        $emAndamento = $this->projetoChamado('Biomedcells 2.0');
        $deOutroSemestre = $this->projetoChamado('AgilPlack');

        $tela = Livewire::withQueryParams(['visao' => 'etapas'])->test(RegistroProjetos::class)
            ->call('moverRegistro', $foto->id, 'analise_documentacao')
            ->call('moverRegistro', $foto->id, 'outra')
            ->call('moverRegistro', $emAndamento->id, 'confirmacao_inpi')
            ->call('moverRegistro', $deOutroSemestre->id, 'confirmacao_inpi');

        $this->assertSame('analise_documentacao', $foto->fresh()->etapa_registro);
        $this->assertNull($emAndamento->fresh()->etapa_registro);
        $this->assertNull($deOutroSemestre->fresh()->etapa_registro);
        $this->assertSeletor($tela->html(), "[data-coluna-registro=analise_documentacao] #cartao-registro-{$foto->id}", 1);
    }

    public function test_numero_de_consultas_nao_cresce_com_os_projetos(): void
    {
        $contar = function (string $url) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($url)->assertOk();

            return count(DB::getQueryLog());
        };

        $antes = [$contar('/registro'), $contar('/registro?visao=etapas')];
        $quadro = Quadro::vigente();
        foreach (range(1, 5) as $n) {
            $projeto = new Projeto(['nome' => "Extra {$n}", 'devs_texto' => 'Ana']);
            $projeto->status = 'concluido';
            $quadro->projetos()->save($projeto);
        }

        $this->assertSame($antes, [$contar('/registro'), $contar('/registro?visao=etapas')]);
    }

    // --- Menu lateral: as áreas (e o painel de dados, para a CITEC) e os semestres agrupados por ano ---

    public function test_menu_tem_as_duas_areas_com_a_atual_marcada(): void
    {
        $vigente = Quadro::vigente();

        $registro = $this->assertSeletor($this->pagina(), '#menu-lateral nav[aria-label=Áreas] a', 3);
        $this->assertSame(route('quadros.show', $vigente), $registro->eq(0)->attr('href'));
        $this->assertMatchesRegularExpression('/Desenvolvimento/', $registro->eq(0)->text());
        $this->assertSame(route('quadros.registro', $vigente), $registro->eq(1)->attr('href'));
        $this->assertSame('page', $registro->eq(1)->attr('aria-current'));

        $desenvolvimento = $this->assertSeletor($this->pagina('/'), '#menu-lateral nav[aria-label=Áreas] a', 3);
        $this->assertSame('page', $desenvolvimento->eq(0)->attr('aria-current'));
        $this->assertNull($desenvolvimento->eq(1)->attr('aria-current'));
        $this->assertSame(route('painel-dados'), $desenvolvimento->eq(2)->attr('href'));
        $this->assertNull($desenvolvimento->eq(2)->attr('aria-current'));
    }

    public function test_semestres_agrupados_por_ano_e_levam_para_a_mesma_area(): void
    {
        Quadro::create(['semestre' => '2025.2']);

        $html = $this->pagina();
        $anos = $this->assertSeletor($html, 'nav[aria-label=Semestres] details[data-ano]', 2);
        $this->assertSame(['2026', '2025'], $anos->each(fn ($ano) => $ano->attr('data-ano')));
        $this->assertNotNull($anos->eq(0)->attr('open'), 'o ano do semestre aberto vem expandido');
        $this->assertNull($anos->eq(1)->attr('open'), 'anos anteriores vêm recolhidos');
        $this->assertSame(2, $anos->eq(0)->filter('a')->count());

        $antigo = $this->quadroDoSemestre('2026.1');
        $this->assertSame(route('quadros.registro', $antigo), $anos->eq(0)->filter('a')->eq(1)->attr('href'));
        $this->assertSame('page', $anos->eq(0)->filter('a')->eq(0)->attr('aria-current'));
    }

    // Passar para "Registrado" pede confirmação: na tabela (a opção) e nas colunas (soltar o cartão).
    public function test_passar_para_registrado_pede_confirmacao(): void
    {
        $foto = $this->projetoChamado('Identifica foto');
        $html = $this->pagina();
        $opcoes = $this->assertSeletor($html, "#etapa-registro-{$foto->id}-opcoes [role=option][data-confirmar]", 1);
        $this->assertSame('registrado', $opcoes->attr('data-valor'));
        $this->assertSame('Marcar como registrado?', $opcoes->attr('data-confirmar-titulo'));

        $html = $this->pagina('/registro?visao=etapas');
        $botao = $this->assertSeletor($html, 'button#confirmar-registro[hidden][data-confirmar]', 1);
        $this->assertStringContainsString("moverRegistro(Number(\$el.dataset.projeto), 'registrado')", $botao->attr('x-on:click'));
        $this->assertStringContainsString('confirmar-registro', $this->coluna($html, 'registrado')->filter('[data-lista]')->attr('x-init'));
        $this->assertStringNotContainsString('confirmar-registro', $this->coluna($html, 'confirmacao_inpi')->filter('[data-lista]')->attr('x-init'));
    }
}
