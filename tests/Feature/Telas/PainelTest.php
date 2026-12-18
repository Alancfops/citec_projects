<?php

namespace Tests\Feature\Telas;

use App\Livewire\FormularioProjeto;
use App\Livewire\QuadroProjetos;
use App\Models\Etapa;
use App\Models\Projeto;
use App\Models\Usuario;
use App\Support\PreviaAcessos;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

// Painel lateral do quadro: detalhe, novo e editar projeto, e o botão "Não finalizado".
class PainelTest extends TestCase
{
    private function pagina(string $url): string
    {
        $resposta = $this->get($url);
        $resposta->assertOk();

        return $resposta->getContent();
    }

    // --- Detalhe ---

    public function test_detalhe_mostra_todos_os_campos_sobre_o_quadro(): void
    {
        $projeto = $this->projetoChamado('Inclusão digital e o apoio à tomada de decisão p/ microempreendedores de Maceió (Plat. Web + I.A.)');
        $html = $this->pagina("/?projeto={$projeto->id}");
        $this->assertSeletor($html, '[role=dialog] h2', 1, '/Inclusão digital/');
        $this->assertSeletor($html, '#projetos-linhas', 1); // o quadro continua atrás da gaveta
        $this->assertSeletor($html, 'dt', 1, 'Aluno solicitante');
        $this->assertSeletor($html, 'dd', 1, 'Carlos Silva');
        $this->assertSeletor($html, 'dd', 1, 'João Lima, Rafa Torres');
        $botao = $this->assertSeletor($html, '#painel-rodape button[wire\:click=editar]', 1);
        $this->assertSame('Editar projeto', $botao->attr('aria-label'));
        $this->assertSame('Editar projeto', $botao->attr('title'));
        $this->assertSame('', trim($botao->text()), 'só o ícone');
    }

    // Editar e Excluir ficam lado a lado (só o ícone) e o Transferir vem depois, na mesma linha do rodapé,
    // com os estilos de sempre (amarelo, contorno vermelho, secundário). O cabeçalho só tem o ✕.
    public function test_editar_transferir_e_excluir_ficam_juntos_no_rodape(): void
    {
        $html = $this->pagina('/?projeto='.$this->projetoChamado('Biomedcells 2.0')->id);
        $rodape = $this->assertSeletor($html, '[role=dialog] #painel-rodape', 1);
        $this->assertSame(
            ['Editar projeto', 'Excluir projeto', 'Transferir para outro semestre'],
            $rodape->filter('button[wire\:click=abrir], button[aria-label]')->each(fn ($b) => $b->attr('aria-label') ?? trim(preg_replace('/\s+/', ' ', $b->text()))),
        );
        $this->assertSeletor($html, '#painel-rodape > button.botao-acao[wire\:click=editar]', 1);
        $this->assertSeletor($html, '#painel-rodape button.botao-secundario[wire\:click=abrir]', 1);
        $this->assertSeletor($html, '#painel-rodape > button.botao-perigo[wire\:click=excluir]', 1);
        // Transferir do tamanho do conteúdo (sem esticar) e, no celular, só "Transferir".
        $transferir = $this->assertSeletor($html, '#painel-rodape button[wire\:click=abrir]', 1);
        $this->assertSame('Transferir para outro semestre', $transferir->attr('title'));
        $this->assertStringNotContainsString('flex-1', $transferir->closest('div')->attr('class'));
        $this->assertDoesNotMatchRegularExpression('/(^|\s)w-full(\s|$)/', $transferir->attr('class'));
        $this->assertSeletor($html, '#painel-rodape button[wire\:click=abrir] span.hidden.sm\:inline', 1, '/para outro semestre/');
        // Travado na base da janela: faixa sticky filha direta do diálogo (que é quem rola), fundo sólido e borda em cima.
        $faixa = $this->assertSeletor($html, '[role=dialog] > div.sticky.bottom-0', 1);
        $this->assertSame(1, $faixa->filter('#painel-rodape')->count());
        $this->assertStringContainsString('bg-white', $faixa->attr('class'));
        $this->assertStringContainsString('border-t', $faixa->attr('class'));
        $this->assertSeletor($html, '#painel-acoes', 0);
        $this->assertSeletor($html, '[role=dialog] button[wire\:click=editar]', 1);
        $this->assertSeletor($html, '[role=dialog] button[wire\:click=excluir]', 1);
        $this->assertSeletor($html, '[role=dialog] button', 0, '/Editar projeto|Excluir projeto/');
    }

    public function test_cabecalho_tem_so_o_fechar(): void
    {
        $nossoLar = $this->projetoChamado('Nosso Lar');
        $urls = ['/?painel=novo', route('quadros.show', ['quadro' => $nossoLar->quadro, 'projeto' => $nossoLar->id]), route('quadros.show', ['quadro' => $nossoLar->quadro, 'projeto' => $nossoLar->id, 'painel' => 'editar'])];
        foreach ($urls as $url) {
            $cabecalho = $this->assertSeletor($this->pagina($url), '[aria-labelledby^="painel-titulo"] > div:first-child', 1);
            $this->assertSame(['Fechar'], $cabecalho->filter('button')->each(fn ($b) => $b->attr('aria-label')), $url);
        }
    }

    public function test_novo_e_editar_nao_tem_rodape_de_acoes(): void
    {
        $nossoLar = $this->projetoChamado('Nosso Lar');
        foreach (['/?painel=novo', route('quadros.show', ['quadro' => $nossoLar->quadro, 'projeto' => $nossoLar->id, 'painel' => 'editar'])] as $url) {
            $this->assertSeletor($this->pagina($url), '#painel-rodape', 0);
        }
    }

    public function test_sem_permissao_some_cada_acao_e_sem_nenhuma_some_o_rodape(): void
    {
        $projeto = $this->projetoChamado('Biomedcells 2.0');
        $casos = [
            [['ver_quadro'], null],
            [['ver_quadro', 'transferir_projetos'], ['Transferir para outro semestre']],
            [['ver_quadro', 'editar_projetos'], ['Editar projeto']],
            [['ver_quadro', 'excluir_projetos', 'transferir_projetos'], ['Excluir projeto', 'Transferir para outro semestre']],
        ];
        foreach ($casos as $i => [$permissoes, $esperado]) {
            $conta = new Usuario(['nome' => "Conta {$i}", 'email' => "conta{$i}@cesmac.edu.br", 'perfil' => PreviaAcessos::PERSONALIZADO, 'permissoes' => $permissoes]);
            $conta->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();
            $this->actingAs($conta);

            $html = $this->pagina("/?projeto={$projeto->id}");
            if ($esperado === null) {
                $this->assertSeletor($html, '#painel-rodape', 0);

                continue;
            }
            $rodape = $this->assertSeletor($html, '#painel-rodape', 1);
            $this->assertSame($esperado, $rodape->filter('button[wire\:click=abrir], button[aria-label]')->each(fn ($b) => $b->attr('aria-label') ?? trim(preg_replace('/\s+/', ' ', $b->text()))), implode(',', $permissoes));
        }
    }

    public function test_campo_vazio_no_detalhe_aparece_como_traco(): void
    {
        $this->assertSeletor($this->pagina('/?projeto='.$this->projetoChamado('S/N')->id), 'dd span', texto: '—');
    }

    public function test_detalhe_mostra_o_rotulo_da_finalidade(): void
    {
        $nossoLar = $this->projetoChamado('Nosso Lar'); // quadro 2026.1
        $this->assertSeletor($this->pagina(route('quadros.show', ['quadro' => $nossoLar->quadro, 'projeto' => $nossoLar->id])), 'dd', 1, 'Projeto de extensão');
        $this->assertSeletor($this->pagina('/?projeto='.$this->projetoChamado('Identifica foto')->id), 'dd', 1, 'Uso interno');
    }

    public function test_painel_mostra_o_resumo_editavel_das_etapas(): void
    {
        $projeto = $this->projetoChamado('Biomedcells 2.0');
        $html = $this->pagina("/?projeto={$projeto->id}&q=bio");
        $this->assertSeletor($html, "#status-projeto-{$projeto->id} button", 1, 'Marcar como não finalizado');
        $this->assertSeletor($html, "[role=dialog] [role=progressbar][aria-valuenow='0'][aria-valuemax='".count(Etapa::NOMES)."']", 1);
        $this->assertSeletor($html, '[role=dialog]', 1, '/Etapa atual: Requisitos/');
        $this->assertSeletor($html, "#etapas-resumo-{$projeto->id} button[aria-haspopup=listbox]", 4);
        $this->assertSeletor($html, '[role=dialog] [data-cartao-projeto]', 0);
        $this->assertSeletor($html, '[role=dialog] a', 0, 'Abrir projeto');
    }

    public function test_projeto_inexistente_na_url_nao_abre_painel(): void
    {
        $this->assertSeletor($this->pagina('/?projeto=999'), 'aside[role=dialog]', 0);
    }

    // --- Não finalizado ---

    public function test_marcar_como_nao_finalizado_pede_confirmacao_e_retomar_nao(): void
    {
        $projeto = $this->projetoChamado('Biomedcells 2.0');
        $botao = $this->assertSeletor($this->pagina("/?projeto={$projeto->id}"), '[role=dialog] button[wire\\:click=alternarNaoFinalizado]', 1);
        $this->assertNull($botao->attr('wire:confirm'), 'sem a caixa do navegador');
        $this->assertSame('Marcar como não finalizado?', $botao->attr('data-confirmar-titulo'));
        $this->assertStringContainsString('Biomedcells 2.0', $botao->attr('data-confirmar'));
        $this->assertSame('Marcar como não finalizado', $botao->attr('data-confirmar-botao'));

        $tela = Livewire::test(QuadroProjetos::class)->call('abrir', $projeto->id)->call('alternarNaoFinalizado');
        $botao = $this->assertSeletor($tela->html(), '[role=dialog] button[wire\\:click=alternarNaoFinalizado]', 1, '/Retomar projeto/');
        $this->assertNull($botao->attr('data-confirmar'));
    }

    public function test_pagina_tem_a_janela_de_confirmacao_do_sistema(): void
    {
        $janela = $this->assertSeletor($this->pagina('/'), '#confirmacao [role=alertdialog][aria-modal=true]', 1);

        $this->assertSame(1, $janela->filter('#confirmacao-titulo')->count());
        $this->assertSame(1, $janela->filter('#confirmacao-mensagem')->count());
        $this->assertSame(1, $janela->filter('button[data-cancelar]')->count());
        $this->assertSame(1, $janela->filter('button[data-confirmar-acao]')->count());
    }

    public function test_marcar_e_retomar_nao_finalizado_atualiza_painel_e_contadores(): void
    {
        $projeto = $this->projetoChamado('Biomedcells 2.0');
        $tela = Livewire::test(QuadroProjetos::class)->call('abrir', $projeto->id)
            ->call('alternarNaoFinalizado')
            ->assertSee('Retomar projeto');
        $this->assertSame('nao_finalizado', $projeto->fresh()->status);
        $this->assertSeletor($tela->html(), '#contador_nao_finalizado', 1, '2');

        $tela->call('alternarNaoFinalizado')->assertSee('Marcar como não finalizado');
        $this->assertSame('em_andamento', $projeto->fresh()->status);
    }

    public function test_nao_finalizado_com_outro_campo_invalido_mostra_o_erro_e_mantem_o_status(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        DB::table('projetos')->where('id', $projeto->id)->update(['finalidade' => 'outro', 'finalidade_outro' => null]);

        $tela = Livewire::test(QuadroProjetos::class)->call('abrir', $projeto->id)->call('alternarNaoFinalizado');
        $this->assertSame('concluido', $projeto->fresh()->status);
        $this->assertSeletor($tela->html(), "#status-projeto-{$projeto->id} span", 1, 'Concluído');
        $this->assertSeletor($tela->html(), "#status-projeto-{$projeto->id} p", 1, '/não pode ficar em branco/');
    }

    // --- Novo projeto ---

    public function test_novo_projeto_abre_formulario_vazio_no_painel(): void
    {
        $html = $this->pagina('/?painel=novo');
        $this->assertSeletor($html, '[role=dialog] h2', 1, 'Novo projeto');
        $this->assertSeletor($html, '[role=dialog] form input#nome[wire\:model=nome][required]', 1);
        $this->assertSeletor($html, 'input#devs_texto', 1);
        $this->assertSeletor($html, 'button[wire\:click="$parent.fecharPainel()"]', 1, 'Cancelar');
    }

    public function test_botao_novo_projeto_abre_o_painel(): void
    {
        Livewire::test(QuadroProjetos::class)->call('novo')
            ->assertSet('painel', 'novo')->assertSet('projeto', null)
            ->assertSee('Novo projeto');
    }

    public function test_cria_projeto_como_nao_iniciado_no_quadro(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        Livewire::test(FormularioProjeto::class, ['quadro' => $quadro])
            ->set('nome', '  App Novo ')->set('professores_texto', 'Lima')->set('devs_texto', 'Ana, João')
            ->call('salvar')
            ->assertHasNoErrors()
            ->assertDispatched('projeto-salvo', id: Projeto::where('nome', 'App Novo')->value('id'));

        $novo = Projeto::where('nome', 'App Novo')->sole();
        $this->assertSame(['nao_iniciado', $quadro->id, ['Ana', 'João']], [$novo->status, $novo->quadro_id, $novo->devs_responsaveis]);
    }

    public function test_projeto_novo_pode_comecar_numa_etapa_adiante(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $tela = Livewire::test(FormularioProjeto::class, ['quadro' => $quadro, 'etapa' => 'design']);
        $this->assertSeletor($tela->html(), '#etapa-opcoes [role=option][aria-selected=true]', 1, 'Prototipagem');
        $tela->set('nome', 'App Adiante')->call('salvar')->assertHasNoErrors();

        $novo = Projeto::where('nome', 'App Adiante')->sole();
        $this->assertSame('design', $novo->etapaAtual()->nome);
        $this->assertSame(['em_andamento', 1], [$novo->status, $novo->etapasConcluidas()]);

        Livewire::test(FormularioProjeto::class, ['quadro' => $quadro])->assertSet('etapa', 'requisitos')
            ->set('nome', 'App Pronto')->set('etapa', 'concluido')->call('salvar');
        $this->assertSame('concluido', Projeto::where('nome', 'App Pronto')->value('status'));

        Livewire::test(FormularioProjeto::class, ['quadro' => $quadro, 'etapa' => 'inventada'])->assertSet('etapa', 'requisitos')
            ->set('nome', 'App Comum')->set('etapa', 'inventada')->call('salvar');
        $this->assertSame('nao_iniciado', Projeto::where('nome', 'App Comum')->value('status'));
    }

    public function test_mais_da_coluna_abre_o_projeto_novo_na_etapa_e_editar_nao_mostra_a_etapa(): void
    {
        $tela = Livewire::test(QuadroProjetos::class)->call('novo', 'validacao')->assertSet('painel', 'novo')->assertSet('etapa', 'validacao');
        $this->assertSeletor($tela->html(), '#etapa-opcoes [role=option][aria-selected=true]', 1, 'Validação');
        $tela->call('fecharPainel')->assertSet('etapa', '')->call('novo', 'xyz')->assertSet('etapa', '');

        $projeto = $this->quadroDoSemestre('2026.2')->projetos()->first();
        $this->assertSeletor(Livewire::test(FormularioProjeto::class, ['quadro' => $projeto->quadro, 'projeto' => $projeto])->html(), '#etapa', 0);
    }

    public function test_depois_de_salvar_o_quadro_mostra_o_projeto_na_tabela_e_o_detalhe_no_painel(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $antes = $quadro->projetos()->count();
        $novo = $quadro->projetos()->create(['nome' => 'App Novo']);

        $tela = Livewire::test(QuadroProjetos::class)->call('novo')->dispatch('projeto-salvo', id: $novo->id)
            ->assertSet('projeto', $novo->id)->assertSet('painel', '');
        $this->assertSeletor($tela->html(), '#projetos-linhas a', 1, '/App Novo/');
        $this->assertSeletor($tela->html(), '#contador_todos', 1, (string) ($antes + 1));
        $this->assertSeletor($tela->html(), '[role=dialog] h2', 1, 'App Novo');
    }

    public function test_criar_sem_nome_mostra_erro_no_campo(): void
    {
        $tela = Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->set('nome', '   ')->call('salvar')
            ->assertHasErrors(['nome'])
            ->assertNotDispatched('projeto-salvo');
        $this->assertSeletor($tela->html(), 'input#nome[aria-invalid=true][aria-describedby=nome_ajuda]', 1);
        $this->assertSeletor($tela->html(), '#nome_ajuda', 1, 'não pode ficar em branco');
    }

    public function test_cria_projeto_com_finalidade_outro_e_o_texto_digitado(): void
    {
        Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->set('nome', 'App Extensão')->set('finalidade', 'outro')->set('finalidade_outro', 'Extensão')
            ->call('salvar')->assertHasNoErrors();
        $novo = Projeto::where('nome', 'App Extensão')->sole();
        $this->assertSame(['outro', 'Extensão'], [$novo->finalidade, $novo->finalidade_outro]);
    }

    public function test_formulario_tem_finalidade_como_lista_com_opcao_em_branco_e_campo_para_outra(): void
    {
        $html = Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadroDoSemestre('2026.2')])->html();
        $this->assertSeletor($html, '#finalidade-opcoes [role=option]', count(Projeto::FINALIDADES) + 1);
        $this->assertSeletor($html, '#finalidade-opcoes [data-valor=""][aria-selected=true]', 1, 'Não informada');
        $this->assertSeletor($html, '#finalidade-opcoes [data-valor=pos_graduacao]', 1, 'Pós-graduação');
        $this->assertSame("\$set('finalidade', 'outro')", $this->assertSeletor($html, '#finalidade-opcoes [data-valor=outro]', 1)->attr('wire:click'));
        // "Qual finalidade?" só aparece com "Outro" escolhido.
        $this->assertSeletor($html, '#finalidade_outro', 0);
        $outro = Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadroDoSemestre('2026.2')])->set('finalidade', 'outro')->html();
        $this->assertSeletor($outro, 'label[for=finalidade_outro]', 1, 'Qual finalidade?*');
        $this->assertSeletor($outro, '#finalidade_outro_campo input#finalidade_outro[x-init]', 1);
    }

    // --- Editar ---

    public function test_editar_pela_url_abre_formulario_preenchido(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        $html = $this->pagina("/?projeto={$projeto->id}&painel=editar");
        $this->assertSeletor($html, '[role=dialog] h2', 1, 'Editar projeto');
        $this->assertSeletor($html, 'input#nome[value="Identifica foto"]', 1);
        $this->assertSeletor($html, 'input#devs_texto[value="Bia Rocha"]', 1);
        $this->assertSeletor($html, '#finalidade-opcoes [aria-selected=true][data-valor=uso_interno]', 1);
        $this->assertSeletor($html, "button[wire\\:click=\"\$parent.abrir({$projeto->id})\"]", 1, 'Cancelar');
    }

    public function test_botao_editar_troca_o_painel_para_o_formulario(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        Livewire::test(QuadroProjetos::class)->call('abrir', $projeto->id)->call('editar')
            ->assertSet('painel', 'editar')->assertSee('Editar projeto');
    }

    public function test_editar_projeto_com_outra_finalidade_ja_traz_outro_marcado_e_o_texto_digitado(): void
    {
        $nossoLar = $this->projetoChamado('Nosso Lar'); // quadro 2026.1
        $html = $this->pagina(route('quadros.show', ['quadro' => $nossoLar->quadro, 'projeto' => $nossoLar->id, 'painel' => 'editar']));
        $this->assertSeletor($html, '#finalidade-opcoes [aria-selected=true][data-valor=outro]', 1);
        $this->assertSeletor($html, 'input#finalidade_outro[value="Projeto de extensão"]', 1);
    }

    public function test_atualiza_campos(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        Livewire::test(FormularioProjeto::class, ['quadro' => $projeto->quadro, 'projeto' => $projeto])
            ->set('orientador', 'Prof. Reis')->call('salvar')
            ->assertHasNoErrors()->assertDispatched('projeto-salvo', id: $projeto->id);
        $this->assertSame('Prof. Reis', $projeto->fresh()->orientador);
        $this->assertSame('concluido', $projeto->fresh()->status);
    }

    public function test_editar_com_nome_em_branco_mostra_erro(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        Livewire::test(FormularioProjeto::class, ['quadro' => $projeto->quadro, 'projeto' => $projeto])
            ->set('nome', '')->call('salvar')->assertHasErrors(['nome' => 'não pode ficar em branco']);
        $this->assertSame('Identifica foto', $projeto->fresh()->nome);
    }

    public function test_edita_finalidade_para_outro_com_o_texto_digitado(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        Livewire::test(FormularioProjeto::class, ['quadro' => $projeto->quadro, 'projeto' => $projeto])
            ->set('finalidade', 'outro')->set('finalidade_outro', 'Pesquisa')->call('salvar')->assertHasNoErrors();
        $this->assertSame('Pesquisa', $projeto->fresh()->rotuloFinalidade());
    }

    public function test_outro_sem_texto_mostra_o_campo_marcado_como_invalido(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        $tela = Livewire::test(FormularioProjeto::class, ['quadro' => $projeto->quadro, 'projeto' => $projeto])
            ->set('finalidade', 'outro')->set('finalidade_outro', '')->call('salvar')
            ->assertHasErrors(['finalidade_outro']);
        $this->assertSeletor($tela->html(), 'input#finalidade_outro[aria-invalid=true][aria-describedby=finalidade_outro_ajuda]', 1);
        $this->assertSeletor($tela->html(), '#finalidade_outro_ajuda', 1, 'não pode ficar em branco');
        $this->assertSeletor($tela->html(), '#finalidade[aria-invalid=true]', 0);
    }

    public function test_finalidade_fora_da_lista_marca_a_lista_como_invalida_e_nao_salva(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        $tela = Livewire::test(FormularioProjeto::class, ['quadro' => $projeto->quadro, 'projeto' => $projeto])
            ->set('finalidade', 'Doutorado')->call('salvar')
            ->assertHasErrors(['finalidade' => 'não é válida']);
        $this->assertSeletor($tela->html(), 'button#finalidade[aria-invalid=true][aria-describedby=finalidade_ajuda]', 1);
        $this->assertSame('uso_interno', $projeto->fresh()->finalidade);
    }

    public function test_finalidade_em_branco_salva_como_nao_informada(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        Livewire::test(FormularioProjeto::class, ['quadro' => $projeto->quadro, 'projeto' => $projeto])
            ->set('finalidade', '')->set('finalidade_outro', '')->call('salvar')->assertHasNoErrors();
        $this->assertNull($projeto->fresh()->finalidade);
    }

    public function test_projeto_de_outro_quadro_nao_e_editado_por_este_formulario(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadroDoSemestre('2026.1'), 'projeto' => $projeto])
            ->assertNotFound();
    }
}
