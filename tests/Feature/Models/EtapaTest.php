<?php

namespace Tests\Feature\Models;

use App\Models\Etapa;
use App\Models\Projeto;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EtapaTest extends TestCase
{
    public function test_no_maximo_uma_etapa_de_cada_tipo_por_projeto(): void
    {
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('etapas')->insert(['projeto_id' => $this->projetoChamado('Identifica foto')->id, 'nome' => 'design']);
    }

    public function test_banco_aceita_exatamente_os_nomes_e_estados_das_constantes(): void
    {
        $novo = $this->quadroDoSemestre('2026.2')->projetos()->create(['nome' => 'Constraints']);
        Etapa::where('projeto_id', $novo->id)->delete();
        foreach (Etapa::NOMES as $indice => $nome) {
            $estado = Etapa::ESTADOS[$indice % count(Etapa::ESTADOS)];
            $this->assertTrue(DB::table('etapas')->insert(['projeto_id' => $novo->id, 'nome' => $nome, 'estado' => $estado]));
        }

        $this->expectException(QueryException::class);
        DB::table('etapas')->insert(['projeto_id' => $novo->id, 'nome' => 'outra']);
    }

    public function test_banco_recusa_estado_fora_da_lista(): void
    {
        $etapa = $this->projetoChamado('Identifica foto')->etapas->first();
        $this->expectException(QueryException::class);
        DB::table('etapas')->where('id', $etapa->id)->update(['estado' => 'talvez']);
    }

    public function test_estados_iniciais_segue_o_status_do_projeto(): void
    {
        $pendentes = array_fill_keys(Etapa::NOMES, 'pendente');
        $this->assertSame($pendentes, Etapa::estadosIniciais('nao_iniciado'));
        $this->assertSame($pendentes, Etapa::estadosIniciais('nao_finalizado'));
        $this->assertSame(array_fill_keys(Etapa::NOMES, 'concluida'), Etapa::estadosIniciais('concluido'));
        $this->assertSame(['requisitos' => 'em_andamento'] + $pendentes, Etapa::estadosIniciais('em_andamento'));
    }

    public function test_rotulos_em_portugues(): void
    {
        $etapa = (new Etapa)->forceFill(['nome' => 'validacao', 'estado' => 'em_revisao']);
        $this->assertSame(['Validação', 'Em revisão'], [$etapa->rotuloNome(), $etapa->rotuloEstado()]);
    }

    public function test_etapas_vem_na_ordem_do_fluxo(): void
    {
        $this->assertSame(Etapa::NOMES, $this->projetoChamado('S/N')->etapas->pluck('nome')->all());
    }

    public function test_alterada_so_depois_de_mudar(): void
    {
        $etapa = $this->projetoChamado('S/N')->etapas->first();
        $this->assertFalse($etapa->alterada());
        $this->travel(1)->minutes();
        $etapa->update(['estado' => 'concluida']);
        $this->assertTrue($etapa->fresh()->alterada());
    }

    // Concluir uma etapa conclui as anteriores (como arrastar o cartão no kanban): o que vem antes de uma
    // etapa pronta não pode continuar pendente. As seguintes não mudam.
    public function test_concluir_uma_etapa_conclui_as_anteriores(): void
    {
        $projeto = $this->quadroDoSemestre('2026.2')->projetos()->create(['nome' => 'Cascata']);
        $etapa = fn (string $nome) => $projeto->etapas()->where('nome', $nome)->first();
        $etapa('design')->mudarPara('em_revisao');

        $etapa('validacao')->mudarPara('concluida');

        $this->assertSame(
            ['requisitos' => 'concluida', 'design' => 'concluida', 'desenvolvimento' => 'concluida', 'validacao' => 'concluida', 'publicacao' => 'pendente'],
            $projeto->etapas()->pluck('estado', 'nome')->all(),
        );
        $this->assertSame('em_andamento', $projeto->fresh()->status);
    }

    private function projetoNovo(): Projeto
    {
        return $this->quadroDoSemestre('2026.2')->projetos()->create(['nome' => 'Cascata']);
    }

    private function estados(Projeto $projeto): array
    {
        return $projeto->etapas()->pluck('estado', 'nome')->all();
    }

    // Caso relatado (14/12/2026): Desenvolvimento em revisão deixava Requisitos e Prototipagem pendentes.
    public function test_em_revisao_conclui_as_anteriores(): void
    {
        $projeto = $this->projetoNovo();

        $projeto->etapas()->where('nome', 'desenvolvimento')->first()->mudarPara('em_revisao');

        $this->assertSame(
            ['requisitos' => 'concluida', 'design' => 'concluida', 'desenvolvimento' => 'em_revisao', 'validacao' => 'pendente', 'publicacao' => 'pendente'],
            $this->estados($projeto),
        );
        $this->assertSame('em_andamento', $projeto->fresh()->status);
    }

    public function test_em_andamento_conclui_as_anteriores(): void
    {
        $projeto = $this->projetoNovo();

        $projeto->etapas()->where('nome', 'validacao')->first()->mudarPara('em_andamento');

        $this->assertSame(
            ['requisitos' => 'concluida', 'design' => 'concluida', 'desenvolvimento' => 'concluida', 'validacao' => 'em_andamento', 'publicacao' => 'pendente'],
            $this->estados($projeto),
        );
        $this->assertSame('em_andamento', $projeto->fresh()->status);
    }

    public function test_em_revisao_reabre_as_seguintes_concluidas(): void
    {
        $projeto = $this->projetoNovo();
        $projeto->moverPara(null);
        $this->assertSame('concluido', $projeto->fresh()->status);

        $projeto->etapas()->where('nome', 'design')->first()->mudarPara('em_revisao');

        $this->assertSame(
            ['requisitos' => 'concluida', 'design' => 'em_revisao', 'desenvolvimento' => 'em_andamento', 'validacao' => 'em_andamento', 'publicacao' => 'em_andamento'],
            $this->estados($projeto),
        );
        $this->assertSame('em_andamento', $projeto->fresh()->status);
    }

    public function test_pendente_nao_mexe_nas_outras(): void
    {
        $projeto = $this->projetoNovo();
        $projeto->moverPara('validacao');

        $projeto->etapas()->where('nome', 'desenvolvimento')->first()->mudarPara('pendente');

        $this->assertSame(
            ['requisitos' => 'concluida', 'design' => 'concluida', 'desenvolvimento' => 'pendente', 'validacao' => 'em_andamento', 'publicacao' => 'pendente'],
            $this->estados($projeto),
        );
    }

    // Para conferir a permissão antes: as etapas que mudarPara mudaria (ela mesma inclusa), na ordem do fluxo.
    public function test_etapas_alteradas_ao_mudar(): void
    {
        $projeto = $this->projetoNovo();
        $projeto->moverPara('validacao'); // requisitos..desenvolvimento concluídas, validação em andamento
        $etapa = fn (string $nome) => $projeto->etapas()->where('nome', $nome)->first();

        $this->assertSame(['desenvolvimento'], $etapa('desenvolvimento')->etapasAlteradasAoMudar('em_revisao')); // validação já não estava concluída
        $this->assertSame(['design'], $etapa('design')->etapasAlteradasAoMudar('pendente'));
        $this->assertSame([], $etapa('validacao')->etapasAlteradasAoMudar('em_andamento'));
        $this->assertSame(['validacao', 'publicacao'], $etapa('publicacao')->etapasAlteradasAoMudar('concluida'));
        $this->assertSame(['requisitos', 'design', 'desenvolvimento'], $this->projetoNovo()->etapas()->where('nome', 'desenvolvimento')->first()->etapasAlteradasAoMudar('em_revisao'));
        $this->assertSame('em_andamento', $etapa('validacao')->estado, 'só consulta, não muda nada');
    }
}
