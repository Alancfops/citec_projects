<?php

namespace Tests\Feature\Models;

use App\Models\Etapa;
use App\Models\Projeto;
use App\Models\Quadro;
use App\Models\Recado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ProjetoTest extends TestCase
{
    private Quadro $quadro;

    protected function setUp(): void
    {
        parent::setUp();
        $this->quadro = $this->quadroDoSemestre('2026.2');
    }

    private function erros(array $dados): array
    {
        return Validator::make(Projeto::normalizarEntrada($dados), Projeto::regras(), Projeto::mensagens())->errors()->toArray();
    }

    private function filtrar(array $filtros = []): Builder
    {
        return $this->quadro->projetos()->getQuery()->filtrar(...$filtros);
    }

    private function nomes(Builder $consulta): array
    {
        return $consulta->pluck('nome')->all();
    }

    // --- Validação e normalização ---

    public function test_nome_e_obrigatorio(): void
    {
        $this->assertSame(['não pode ficar em branco'], $this->erros(['nome' => '  '])['nome']);
    }

    public function test_finalidade_aceita_so_as_opcoes_da_lista_ou_vazio(): void
    {
        foreach (Projeto::FINALIDADES as $finalidade) {
            $this->assertSame([], $this->erros(['nome' => 'X', 'finalidade' => $finalidade, 'finalidade_outro' => 'Extensão']), $finalidade);
        }
        $this->assertSame([], $this->erros(['nome' => 'X', 'finalidade' => '']));
        $this->assertSame(['não é válida'], $this->erros(['nome' => 'X', 'finalidade' => 'Especialização'])['finalidade']);
    }

    // O banco repete a lista: cada finalidade grava, valor fora da lista é barrado pelo CHECK.
    public function test_banco_aceita_cada_finalidade_da_lista_e_barra_as_outras(): void
    {
        $id = $this->quadro->projetos()->value('id');
        foreach (Projeto::FINALIDADES as $finalidade) {
            DB::table('projetos')->where('id', $id)->update(['finalidade' => $finalidade]);
            $this->assertSame($finalidade, DB::table('projetos')->where('id', $id)->value('finalidade'));
        }

        $this->expectException(QueryException::class);
        DB::table('projetos')->where('id', $id)->update(['finalidade' => 'especializacao']);
    }

    public function test_finalidade_outro_exige_o_texto_digitado(): void
    {
        $this->assertSame(['não pode ficar em branco'], $this->erros(['nome' => 'X', 'finalidade' => 'outro', 'finalidade_outro' => '  '])['finalidade_outro']);
    }

    public function test_normalizar_entrada_apara_texto_e_troca_vazio_por_null(): void
    {
        $dados = Projeto::normalizarEntrada(['nome' => ' X ', 'orientador' => '   ', 'devs_texto' => ' Ana ']);
        $this->assertSame(['nome' => 'X', 'orientador' => null, 'devs_texto' => ' Ana '], $dados);
    }

    public function test_save_transforma_texto_em_branco_em_null(): void
    {
        $projeto = $this->quadro->projetos()->create(['nome' => ' X ', 'orientador' => '   ']);
        $this->assertSame('X', $projeto->fresh()->nome);
        $this->assertNull($projeto->fresh()->orientador);
    }

    public function test_finalidade_diferente_de_outro_limpa_o_texto_livre_ao_salvar(): void
    {
        $projeto = $this->quadro->projetos()->create(['nome' => 'X', 'finalidade' => 'outro', 'finalidade_outro' => 'Extensão']);
        $projeto->update(['finalidade' => 'tcc']);
        $this->assertNull($projeto->fresh()->finalidade_outro);
    }

    public function test_finalidade_e_status_nao_sao_atribuiveis_em_massa_fora_da_lista(): void
    {
        $projeto = $this->quadro->projetos()->create(['nome' => 'Massa', 'status' => 'concluido', 'quadro_id' => 999]);
        $this->assertSame('nao_iniciado', $projeto->fresh()->status);
        $this->assertSame($this->quadro->id, $projeto->fresh()->quadro_id);
    }

    // --- Persistência e banco ---

    public function test_novo_projeto_comeca_como_nao_iniciado(): void
    {
        $projeto = $this->quadro->projetos()->create(['nome' => 'Novo']);
        $this->assertSame('nao_iniciado', $projeto->fresh()->status);
    }

    public function test_pertence_a_um_quadro(): void
    {
        $this->assertTrue($this->quadro->is($this->projetoChamado('Identifica foto')->quadro));
    }

    public function test_devs_responsaveis_persiste_como_lista_no_banco(): void
    {
        $projeto = $this->quadro->projetos()->create(['nome' => 'Lista', 'devs_texto' => 'Ana, João, "Zé" \\ Silva']);
        $this->assertSame(['Ana', 'João', '"Zé" \\ Silva'], $projeto->fresh()->devs_responsaveis);
        $this->assertSame('{Ana,João,"\"Zé\" \\\\ Silva"}', DB::table('projetos')->where('id', $projeto->id)->value('devs_responsaveis'));
    }

    public function test_devs_texto_separa_por_virgula_e_ignora_vazios(): void
    {
        $projeto = new Projeto(['devs_texto' => ' Ana , ,João,  ']);
        $this->assertSame(['Ana', 'João'], $projeto->devs_responsaveis);
        $this->assertSame('Ana, João', $projeto->devs_texto);
        $this->assertSame([], (new Projeto(['devs_texto' => '']))->devs_responsaveis);
    }

    public function test_banco_exige_nome_e_status_valido_mesmo_sem_passar_pela_validacao(): void
    {
        foreach ([['nome' => null], ['nome' => 'X', 'status' => 'invalido'], ['nome' => 'X', 'finalidade' => 'Doutorado']] as $linha) {
            try {
                DB::transaction(fn () => DB::table('projetos')->insert(['quadro_id' => $this->quadro->id, ...$linha]));
                $this->fail('deveria recusar '.json_encode($linha));
            } catch (QueryException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertTrue(DB::table('projetos')->insert(['quadro_id' => $this->quadro->id, 'nome' => 'Y', 'finalidade' => null]));
    }

    public function test_banco_exige_quadro_existente(): void
    {
        $this->expectException(QueryException::class);
        DB::table('projetos')->insert(['quadro_id' => 999, 'nome' => 'Órfão']);
    }

    public function test_extensao_unaccent_esta_habilitada_no_banco(): void
    {
        $this->assertTrue(DB::table('pg_extension')->where('extname', 'unaccent')->exists());
    }

    // --- Rótulos ---

    public function test_rotulos_em_portugues(): void
    {
        $this->assertSame('Não finalizado', (new Projeto)->forceFill(['status' => 'nao_finalizado'])->rotuloStatus());
        $this->assertSame(['tcc', 'mestrado', 'doutorado', 'pos_graduacao', 'uso_interno', 'outro'], Projeto::FINALIDADES);
        $this->assertSame(['TCC', 'Mestrado', 'Doutorado', 'Pós-graduação', 'Uso interno', 'Outro'], array_values(Projeto::ROTULOS_FINALIDADE));
        $this->assertSame(Projeto::FINALIDADES, array_keys(Projeto::ROTULOS_FINALIDADE));
    }

    public function test_rotulo_finalidade_mostra_o_texto_digitado_quando_e_outro(): void
    {
        $this->assertSame('Extensão', (new Projeto(['finalidade' => 'outro', 'finalidade_outro' => 'Extensão']))->rotuloFinalidade());
        $this->assertSame('Pós-graduação', (new Projeto(['finalidade' => 'pos_graduacao']))->rotuloFinalidade());
        $this->assertSame('Doutorado', (new Projeto(['finalidade' => 'doutorado']))->rotuloFinalidade());
        $this->assertNull((new Projeto(['finalidade' => null]))->rotuloFinalidade());
    }

    // --- Busca, filtro e ordenação ---

    public function test_filtrar_por_status(): void
    {
        $status = $this->filtrar(['status' => 'concluido'])->pluck('status')->unique()->all();
        $this->assertSame(['concluido'], $status);
    }

    public function test_status_desconhecido_no_filtro_e_ignorado(): void
    {
        $this->assertSame($this->quadro->projetos()->count(), $this->filtrar(['status' => 'xyz'])->count());
    }

    public function test_busca_ignora_caixa_e_acento_em_nome_professor_e_devs(): void
    {
        $this->assertStringContainsString('Inclusão digital', implode(' ', $this->nomes($this->filtrar(['q' => 'inclusao']))));
        $this->assertStringContainsString('Inclusão digital', implode(' ', $this->nomes($this->filtrar(['q' => 'INCLUSÃO']))));
        $this->assertContains('Wagner', $this->filtrar(['q' => 'WAGNER'])->pluck('professor_cliente'));
        $this->assertContains('Identifica foto', $this->nomes($this->filtrar(['q' => 'bia'])));
        $this->assertStringContainsString('Inclusão digital', implode(' ', $this->nomes($this->filtrar(['q' => 'joao lima']))));
    }

    public function test_busca_fica_restrita_ao_escopo_recebido(): void
    {
        $this->assertSame([], $this->nomes($this->filtrar(['q' => 'AgilPlack'])));
        $this->assertSame(['AgilPlack'], $this->nomes(Projeto::query()->filtrar(q: 'agilplack')));
    }

    public function test_busca_por_curinga_e_literal(): void
    {
        foreach (['%', '_', '\\'] as $curinga) {
            $this->assertSame([], $this->nomes($this->filtrar(['q' => $curinga])), $curinga);
        }
    }

    public function test_busca_combina_com_filtro_de_status(): void
    {
        $this->assertSame(['Identifica foto'], $this->nomes($this->filtrar(['q' => 'foto', 'status' => 'concluido'])));
        $this->assertSame([], $this->nomes($this->filtrar(['q' => 'foto', 'status' => 'em_andamento'])));
    }

    public function test_ordena_por_nome_ascendente_por_padrao_inclusive_com_coluna_invalida(): void
    {
        $nomes = $this->nomes($this->filtrar(['sort' => ';drop', 'dir' => 'xyz']));
        $esperado = $nomes;
        usort($esperado, fn ($a, $b) => strcmp($this->normalizar($a), $this->normalizar($b)));
        $this->assertSame($esperado, $nomes);
    }

    public function test_ordena_por_nome_descendente_ignorando_acento_e_caixa(): void
    {
        $nomes = $this->nomes($this->filtrar(['sort' => 'nome', 'dir' => 'desc']));
        $esperado = $nomes;
        usort($esperado, fn ($a, $b) => strcmp($this->normalizar($b), $this->normalizar($a)));
        $this->assertSame($esperado, $nomes);
    }

    public function test_ordena_por_status_desc_e_deixa_vazios_no_fim_ao_ordenar_por_devs(): void
    {
        $status = $this->filtrar(['sort' => 'status', 'dir' => 'desc'])->pluck('status')->all();
        $esperado = $status;
        usort($esperado, fn ($a, $b) => array_search($b, Projeto::STATUS) <=> array_search($a, Projeto::STATUS));
        $this->assertSame($esperado, $status);

        $devs = $this->filtrar(['sort' => 'devs', 'dir' => 'desc'])->get()->map->devs_texto->all();
        $primeiroVazio = array_search('', $devs, true);
        $this->assertSame([''], array_values(array_unique(array_slice($devs, $primeiroVazio))), 'vazios devem ficar no fim');
        $comValor = array_slice($devs, 0, $primeiroVazio);
        $esperado = $comValor;
        usort($esperado, fn ($a, $b) => strcmp($this->normalizar($b), $this->normalizar($a)));
        $this->assertSame($esperado, $comValor);
    }

    public function test_professor_vazio_fica_no_fim_tambem_em_ordem_ascendente(): void
    {
        $semProfessor = $this->quadro->projetos()->create(['nome' => 'AAA sem professor']);
        $projetos = $this->filtrar(['sort' => 'professor', 'dir' => 'asc'])->get();
        $this->assertTrue($semProfessor->is($projetos->last()));
    }

    public function test_empate_na_ordenacao_desempata_por_id(): void
    {
        $iguais = collect(range(1, 3))->map(fn () => $this->quadro->projetos()->create(['nome' => 'Zeta'])->id)->all();
        foreach (['asc', 'desc'] as $direcao) {
            $ids = $this->filtrar(['sort' => 'nome', 'dir' => $direcao])->where('nome', 'Zeta')->pluck('id')->all();
            $this->assertSame($iguais, $ids, $direcao);
        }
    }

    public function test_busca_geral_procura_em_todos_os_quadros_semestre_mais_recente_primeiro_e_depois_nome(): void
    {
        $antigo = $this->quadroDoSemestre('2026.1');
        $antigo->projetos()->create(['nome' => 'Beta busca']);
        $antigo->projetos()->create(['nome' => 'Álfa busca']);
        $this->quadro->projetos()->create(['nome' => 'Gama busca']);

        $resultado = Projeto::buscaGeral('BUSCA')->get();
        $this->assertSame(['Gama busca', 'Álfa busca', 'Beta busca'], $resultado->pluck('nome')->all());
        $this->assertTrue($resultado->first()->relationLoaded('quadro'), 'quadro deve vir carregado junto');
        $this->assertSame('2026.2', $resultado->first()->quadro->semestre);
    }

    public function test_busca_geral_filtra_por_status_e_ignora_status_invalido(): void
    {
        $this->assertSame(['Nosso Lar'], $this->nomes(Projeto::buscaGeral('marina', 'concluido')));
        $this->assertSame([], $this->nomes(Projeto::buscaGeral('marina', 'em_andamento')));
        $this->assertSame(['Nosso Lar'], $this->nomes(Projeto::buscaGeral('marina', 'xyz')));
    }

    // --- Etapas e status calculado ---

    private function mudarEtapas(Projeto $projeto, array $estados): Projeto
    {
        foreach ($estados as $nome => $estado) {
            $projeto->etapas()->where('nome', $nome)->firstOrFail()->update(['estado' => $estado]);
        }

        return $projeto->fresh();
    }

    public function test_projeto_novo_nasce_com_as_5_etapas_pendentes_na_ordem_do_fluxo(): void
    {
        $projeto = $this->quadro->projetos()->create(['nome' => 'Com etapas']);
        $this->assertSame(Etapa::NOMES, $projeto->etapas->pluck('nome')->all());
        $this->assertSame(['pendente'], $projeto->etapas->pluck('estado')->unique()->all());
        $this->assertSame('nao_iniciado', $projeto->status);
    }

    public function test_status_segue_as_etapas(): void
    {
        $projeto = $this->quadro->projetos()->create(['nome' => 'Calculado']);
        $this->assertSame('em_andamento', $this->mudarEtapas($projeto, ['design' => 'em_revisao'])->status);
        $this->assertSame('nao_iniciado', $this->mudarEtapas($projeto, ['design' => 'pendente'])->status);
        $this->assertSame('em_andamento', $this->mudarEtapas($projeto, ['requisitos' => 'concluida'])->status);
        $this->assertSame('concluido', $this->mudarEtapas($projeto, array_fill_keys(Etapa::NOMES, 'concluida'))->status);
    }

    public function test_nao_finalizado_trava_o_calculo_e_retomar_volta_ao_calculado(): void
    {
        $projeto = $this->quadro->projetos()->create(['nome' => 'Pausado']);
        $projeto->definirNaoFinalizado(true);
        $projeto->save();
        $this->assertSame('nao_finalizado', $this->mudarEtapas($projeto, ['requisitos' => 'concluida'])->status);

        $projeto = $projeto->fresh();
        $projeto->definirNaoFinalizado(false);
        $projeto->save();
        $this->assertSame('em_andamento', $projeto->fresh()->status);
    }

    public function test_desmarcar_nao_finalizado_em_projeto_que_nao_esta_assim_nao_muda_nada(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        $projeto->definirNaoFinalizado(false);
        $projeto->save();
        $this->assertSame('concluido', $projeto->fresh()->status);
    }

    public function test_recalculo_respeita_nao_finalizado_marcado_por_outra_aba(): void
    {
        $projeto = $this->quadro->projetos()->create(['nome' => 'Outra aba pausou']);
        $design = $projeto->etapas->firstWhere('nome', 'design');
        $outraAba = Projeto::find($projeto->id);
        $outraAba->definirNaoFinalizado(true);
        $outraAba->save();

        $design->update(['estado' => 'concluida']);
        $this->assertSame('nao_finalizado', $projeto->fresh()->status);
    }

    public function test_trocar_etapa_funciona_mesmo_com_outro_campo_do_projeto_invalido(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        DB::table('projetos')->where('id', $projeto->id)->update(['finalidade' => 'outro', 'finalidade_outro' => null]);
        $projeto->etapas()->where('nome', 'publicacao')->first()->update(['estado' => 'em_revisao']);
        $this->assertSame('em_andamento', $projeto->fresh()->status);
    }

    public function test_apagar_o_projeto_apaga_as_etapas(): void
    {
        $projeto = $this->quadro->projetos()->create(['nome' => 'Some']);
        $antes = Etapa::count();
        Projeto::where('id', $projeto->id)->delete();
        $this->assertSame($antes - 5, Etapa::count());
    }

    public function test_etapas_concluidas_conta_as_etapas_concluidas(): void
    {
        $this->assertSame(5, $this->projetoChamado('Identifica foto')->etapasConcluidas());
        $this->assertSame(0, $this->projetoChamado('Biomedcells 2.0')->etapasConcluidas());
    }

    public function test_erros_de_validacao_confere_o_projeto_inteiro(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        $this->assertSame([], $projeto->errosDeValidacao());
        $projeto->forceFill(['finalidade' => 'outro', 'finalidade_outro' => null]);
        $this->assertSame(['finalidade_outro' => ['não pode ficar em branco']], $projeto->errosDeValidacao());
    }

    // --- Etapa atual (coluna do kanban) ---

    public function test_etapa_atual_e_a_primeira_nao_concluida_e_null_quando_todas_concluidas(): void
    {
        $projeto = $this->quadro->projetos()->create(['nome' => 'Kanban']);
        $this->assertSame('requisitos', $projeto->etapaAtual()->nome);

        $projeto = $this->mudarEtapas($projeto, ['requisitos' => 'concluida', 'design' => 'em_revisao']);
        $this->assertSame('design', $projeto->etapaAtual()->nome);

        $projeto = $this->mudarEtapas($projeto, array_fill_keys(Etapa::NOMES, 'concluida'));
        $this->assertNull($projeto->etapaAtual());
    }

    // --- Mover o projeto pela trilha (arrastar o cartão para outra etapa) ---

    private function estados(Projeto $projeto): array
    {
        return $projeto->fresh()->etapas->pluck('estado', 'nome')->all();
    }

    public function test_mover_para_frente_conclui_as_anteriores_e_poe_a_nova_em_andamento(): void
    {
        $projeto = $this->quadro->projetos()->create(['nome' => 'Trilha']);
        $projeto->moverPara('desenvolvimento');

        $this->assertSame(['requisitos' => 'concluida', 'design' => 'concluida', 'desenvolvimento' => 'em_andamento',
            'validacao' => 'pendente', 'publicacao' => 'pendente'], $this->estados($projeto));
        $this->assertSame('em_andamento', $projeto->fresh()->status);
    }

    public function test_mover_para_tras_reabre_a_etapa_e_volta_as_seguintes_para_pendente(): void
    {
        $projeto = $this->projetoChamado('Identifica foto'); // tudo concluído
        $projeto->moverPara('design');

        $this->assertSame(['requisitos' => 'concluida', 'design' => 'em_andamento', 'desenvolvimento' => 'pendente',
            'validacao' => 'pendente', 'publicacao' => 'pendente'], $this->estados($projeto));
        $this->assertSame('em_andamento', $projeto->fresh()->status);
    }

    public function test_mover_para_a_etapa_em_que_ja_esta_mantem_em_revisao(): void
    {
        $projeto = $this->quadro->projetos()->create(['nome' => 'Revisão']);
        $this->mudarEtapas($projeto, ['requisitos' => 'em_revisao']);
        $projeto->moverPara('requisitos');
        $this->assertSame('em_revisao', $this->estados($projeto)['requisitos']);
    }

    public function test_mover_para_concluido_conclui_tudo(): void
    {
        $projeto = $this->quadro->projetos()->create(['nome' => 'Fim']);
        $projeto->moverPara(null);
        $this->assertSame(array_fill_keys(Etapa::NOMES, 'concluida'), $this->estados($projeto));
        $this->assertSame('concluido', $projeto->fresh()->status);
    }

    public function test_mover_respeita_nao_finalizado(): void
    {
        $projeto = $this->projetoChamado('Sist. Gestor');
        $projeto->moverPara('validacao');
        $this->assertSame('nao_finalizado', $projeto->fresh()->status);
        $this->assertSame('em_andamento', $this->estados($projeto)['validacao']);
    }

    // --- Observações (recados) ---

    public function test_recados_do_mais_novo_ao_mais_antigo_e_apagados_com_o_projeto(): void
    {
        $projeto = $this->quadro->projetos()->create(['nome' => 'Com recados']);
        $antigo = $projeto->adicionarRecado("  Cliente pediu reunião.\nVer com o setor.  ");
        Carbon::setTestNow(now()->addMinute());
        $projeto->adicionarRecado('Depois');

        $this->assertSame(['Depois', "Cliente pediu reunião.\nVer com o setor."], $projeto->recados()->pluck('texto')->all());
        $this->assertSame(['CITEC', 'Equipe CITEC'], [$antigo->equipe, $antigo->autor]);

        $projeto->delete();
        $this->assertSame(0, Recado::count());
    }

    public function test_recado_vazio_e_recusado(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->quadro->projetos()->create(['nome' => 'X'])->adicionarRecado('   ');
    }
}
