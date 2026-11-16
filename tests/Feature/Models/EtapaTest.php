<?php

namespace Tests\Feature\Models;

use App\Models\Etapa;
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
}
