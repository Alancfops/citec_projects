<?php

namespace Tests\Feature\Telas;

use App\Models\Projeto;
use Tests\TestCase;

// Modo apresentação: o mural do semestre para a TV da CITEC.
class ApresentacaoTest extends TestCase
{
    private function url(string $semestre = '2026.2'): string
    {
        return route('quadros.apresentacao', $this->quadroDoSemestre($semestre));
    }

    private function pagina(string $semestre = '2026.2'): string
    {
        $resposta = $this->get($this->url($semestre));
        $resposta->assertOk();

        return $resposta->getContent();
    }

    public function test_so_o_perfil_citec_abre_a_apresentacao(): void
    {
        $this->pagina();

        $this->entrarComo('ana.souza@cesmac.edu.br');
        $this->get($this->url())->assertForbidden();
    }

    public function test_sem_login_vai_para_o_login(): void
    {
        $this->sairDaConta();
        $this->get($this->url())->assertRedirect(route('login'));
    }

    public function test_botao_no_quadro_so_para_a_citec(): void
    {
        $quadro = $this->quadroDoSemestre('2026.1');
        $botao = $this->assertSeletor($this->get(route('quadros.show', $quadro))->getContent(), 'a#abrir-apresentacao', 1, '/Modo apresentação/');
        $this->assertSame(route('quadros.apresentacao', $quadro), $botao->attr('href'));

        $this->entrarComo('ana.souza@cesmac.edu.br');
        $this->assertSeletor($this->get(route('quadros.show', $quadro))->getContent(), '#abrir-apresentacao', 0);
    }

    public function test_mural_sem_os_nao_finalizados_e_sem_o_menu_do_sistema(): void
    {
        $html = $this->pagina();

        $this->assertSeletor($html, 'h1', 1, '/Projetos do semestre\s*2026\.2/');
        $this->assertSeletor($html, '[data-cartao]', 11);
        $this->assertSeletor($html, '[data-cartao]', 0, '/Sist\. Gestor/');
        $this->assertSeletor($html, '#menu-lateral', 0);
        $this->assertSeletor($html, 'a#voltar-ao-sistema', 1, '/Voltar ao sistema/');
    }

    // Controles que aparecem ao mexer o mouse: tema, pausar, anterior/próxima, tela cheia e voltar.
    public function test_controles_da_apresentacao(): void
    {
        $controles = $this->assertSeletor($this->pagina(), '#controles-apresentacao', 1);

        foreach (['#alternar-tema-apresentacao', '#pausar-apresentacao', '#pagina-anterior', '#proxima-pagina', '#tela-cheia'] as $botao) {
            $this->assertSame(1, $controles->filter("button{$botao}")->count(), "Falta {$botao}");
        }
        $this->assertSame(1, $controles->filter('a#voltar-ao-sistema')->count());
    }

    // O tema da TV é guardado à parte do sistema (escuro por padrão) e aplicado antes do CSS.
    public function test_tema_proprio_da_apresentacao_escuro_por_padrao(): void
    {
        $html = $this->pagina();

        $this->assertSeletor($html, 'html.dark', 1);
        $script = $this->assertSeletor($html, 'head script[data-tema]', 1);
        $this->assertStringContainsString("'tema-apresentacao'", $script->text());
    }

    public function test_cartao_mostra_finalidade_devs_professor_curso_e_etapa_atual(): void
    {
        $this->projetoChamado('Biomedcells 2.0')->moverPara('desenvolvimento');

        $cartao = $this->assertSeletor($this->pagina(), '[data-cartao]', 1, '/Biomedcells 2\.0/');
        $this->assertSame('Uso interno', trim($cartao->filter('[data-finalidade]')->text()));
        $this->assertSame('Pedro Alves', trim($cartao->filter('[data-devs]')->text()));
        $this->assertMatchesRegularExpression('/Interno\s*·\s*Biomedicina/', $cartao->filter('[data-solicitante]')->text());
        $this->assertMatchesRegularExpression('/Desenvolvimento/', $cartao->filter('[data-etapa-atual]')->text());
        $this->assertSame(2, $cartao->filter('[data-barra] .concluida')->count());
        $this->assertSame(1, $cartao->filter('[data-barra] .atual')->count());
    }

    public function test_concluido_aparece_como_concluido(): void
    {
        $cartao = $this->assertSeletor($this->pagina(), '[data-cartao]', 1, '/Identifica foto/');
        $this->assertMatchesRegularExpression('/Concluído/', $cartao->filter('[data-etapa-atual]')->text());
        $this->assertSame(4, $cartao->filter('[data-barra] .concluida')->count());
    }

    public function test_nunca_mostra_aluno_solicitante_nem_recados(): void
    {
        $projeto = $this->projetoChamado('Inclusão digital e o apoio à tomada de decisão p/ microempreendedores de Maceió (Plat. Web + I.A.)');
        $projeto->adicionarRecado('Recado interno que não pode ir para a TV');

        $html = $this->pagina();

        $this->assertStringNotContainsString('Carlos Silva', $html); // aluno solicitante
        $this->assertStringNotContainsString('Recado interno', $html);
    }

    public function test_numeros_do_semestre(): void
    {
        $numeros = $this->assertSeletor($this->pagina(), '#numeros-semestre', 1);

        $this->assertMatchesRegularExpression('/11\s*projetos/', $numeros->text());
        $this->assertMatchesRegularExpression('/6\s*desenvolvedores/', $numeros->text());
        $this->assertMatchesRegularExpression('/7\s*cursos e setores atendidos/', $numeros->text());
        $this->assertStringNotContainsString('registrados no INPI', $numeros->text());
    }

    public function test_semestre_sem_projetos(): void
    {
        $this->quadroDoSemestre('2026.2')->projetos()->delete();

        $html = $this->pagina();
        $this->assertSeletor($html, '[data-cartao]', 0);
        $this->assertSeletor($html, 'p', 1, 'Nenhum projeto neste semestre ainda.');
    }

    // A página inteira recarrega ao fim de uma volta (no mínimo 60 s): pega as mudanças e mantém a sessão viva.
    public function test_recarrega_sozinha_e_sem_wire_poll(): void
    {
        $html = $this->pagina();
        $this->assertSeletor($html, '[data-recarregar-segundos="60"]', 1);
        $this->assertStringNotContainsString('wire:poll', $html);
    }

    // Cartões por página conforme a tela (o Alpine escolhe o modo): TV deitada 8 (4×2), tela grande 15 (5×3),
    // TV em pé 8 (2×4), celular 3 (1×3; 2 se for baixo) e tela baixa 3 (3×1). A grade de cada modo vem do CSS.
    public function test_cartoes_por_pagina_conforme_a_tela(): void
    {
        $html = $this->pagina();
        $mural = $this->assertSeletor($html, '#mural[data-recarregar-segundos]', 1);

        $this->assertSame('11', $mural->attr('data-total'));
        $this->assertSame('paisagem', $mural->attr('data-modo'));
        $this->assertSame('8', $mural->attr('data-por-pagina'));
        $this->assertSame('15', $mural->attr('data-por-pagina-tela-grande'));
        $this->assertSame('8', $mural->attr('data-por-pagina-retrato'));
        $this->assertSame('3', $mural->attr('data-por-pagina-celular'));
        $this->assertSame('2', $mural->attr('data-por-pagina-celular-curto'));
        $this->assertSame('3', $mural->attr('data-por-pagina-baixa'));
        $this->assertSame('10', $mural->attr('data-segundos-por-pagina'));
        foreach (["celular: '(max-width: 639px)'", "baixa: '(max-height: 559px)'", "retrato: '(orientation: portrait)'"] as $consulta) {
            $this->assertStringContainsString($consulta, $mural->attr('x-data'));
        }

        $grade = $this->assertSeletor($html, 'ul:has(> [data-cartao])', 1)->attr('class');
        foreach (['grid-cols-4 grid-rows-2', 'group-data-[modo=tela-grande]/mural:grid-cols-5', 'group-data-[modo=retrato]/mural:grid-cols-2',
            'group-data-[modo=retrato]/mural:grid-rows-4', 'group-data-[modo=celular]/mural:grid-cols-1', 'group-data-[modo=baixa]/mural:grid-cols-3'] as $classe) {
            $this->assertStringContainsString($classe, $grade);
        }
    }

    // No celular os botões ficam só com o ícone, mas com o nome para leitor de tela.
    public function test_no_celular_os_controles_mantem_o_nome_acessivel(): void
    {
        $html = $this->pagina();
        foreach (['#tela-cheia', '#voltar-ao-sistema', '#pausar-apresentacao', '#alternar-tema-apresentacao'] as $botao) {
            $this->assertSeletor($html, "{$botao} span.group-data-\[modo\=celular\]\/mural\:sr-only", 1);
        }
    }

    public function test_barra_segue_o_estado_de_cada_etapa(): void
    {
        $projeto = $this->projetoChamado('Badges p/ alunos Odont.');
        $projeto->etapas->firstWhere('nome', 'design')->update(['estado' => 'concluida']);

        $cartao = $this->assertSeletor($this->pagina(), '[data-cartao]', 1, '/Badges p\/ alunos Odont\./');
        $segmentos = $cartao->filter('[data-barra] span');
        $this->assertStringContainsString('atual', $segmentos->eq(0)->attr('class')); // requisitos ainda pendente
        $this->assertStringContainsString('concluida', $segmentos->eq(1)->attr('class'));
        $this->assertSame(1, $cartao->filter('[data-barra] .concluida')->count());
    }

    public function test_consultas_nao_crescem_com_o_numero_de_projetos(): void
    {
        $contar = function () {
            \DB::enableQueryLog();
            \DB::flushQueryLog();
            $this->pagina();

            return count(\DB::getQueryLog());
        };

        $antes = $contar();
        $quadro = $this->quadroDoSemestre('2026.2');
        foreach (range(1, 5) as $i) {
            $quadro->projetos()->save(new Projeto(['nome' => "Extra {$i}", 'devs_texto' => "Dev {$i}"]));
        }

        $this->assertSame($antes, $contar());
    }
}
