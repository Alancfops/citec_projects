<?php

namespace Tests\Feature\Models;

use App\Models\Projeto;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Registro de software: o projeto concluído entra no acompanhamento da publicação, com etapas próprias.
class RegistroTest extends TestCase
{
    public function test_etapas_do_registro_em_ordem_com_registrado_no_fim(): void
    {
        $this->assertSame(['envio_documentacao', 'analise_documentacao', 'confirmacao_inpi', 'analise_inpi', 'registrado'], Projeto::ETAPAS_REGISTRO);
        $this->assertSame('Confirmação INPI', Projeto::ROTULOS_ETAPA_REGISTRO['confirmacao_inpi']);
    }

    public function test_projeto_concluido_comeca_na_primeira_etapa_do_registro(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');

        $this->assertNull($projeto->etapa_registro);
        $this->assertSame('envio_documentacao', $projeto->etapaRegistro());
        $this->assertSame('Envio da documentação', $projeto->rotuloEtapaRegistro());
        $this->assertSame(1, $projeto->posicaoNoRegistro());
    }

    public function test_so_projetos_concluidos_estao_no_registro(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');

        $nomes = $quadro->projetos()->emRegistro()->orderBy('nome')->pluck('nome')->all();

        $this->assertSame(['Frontend acessível p/ mulheres: formação técnica com WCAG', 'Identifica foto'], $nomes);
    }

    public function test_filtra_pela_etapa_do_registro_com_vazio_valendo_a_primeira(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $this->projetoChamado('Identifica foto')->moverRegistroPara('confirmacao_inpi');

        $this->assertSame(['Identifica foto'], $quadro->projetos()->emRegistro()->naEtapaDoRegistro('confirmacao_inpi')->pluck('nome')->all());
        $this->assertSame(['Frontend acessível p/ mulheres: formação técnica com WCAG'],
            $quadro->projetos()->emRegistro()->naEtapaDoRegistro('envio_documentacao')->pluck('nome')->all());
        $this->assertSame(2, $quadro->projetos()->emRegistro()->naEtapaDoRegistro('outra')->count(), 'etapa inválida não filtra');
    }

    public function test_mover_no_registro_grava_a_etapa(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');

        $projeto->moverRegistroPara('registrado');

        $this->assertSame('registrado', $projeto->fresh()->etapa_registro);
        $this->assertTrue($projeto->fresh()->registrado());
        $this->assertSame(5, $projeto->fresh()->posicaoNoRegistro());
    }

    public function test_nao_move_no_registro_projeto_que_nao_foi_concluido(): void
    {
        $projeto = $this->projetoChamado('S/N');

        $this->expectException(\InvalidArgumentException::class);
        $projeto->moverRegistroPara('confirmacao_inpi');
    }

    public function test_nao_aceita_etapa_desconhecida(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');

        $this->expectException(\InvalidArgumentException::class);
        $projeto->moverRegistroPara('arquivado');
    }

    public function test_projeto_reaberto_sai_do_registro_e_volta_na_mesma_etapa_quando_concluir_de_novo(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        $projeto->moverRegistroPara('analise_inpi');

        $projeto->moverPara('validacao');
        $this->assertSame(0, $projeto->quadro->projetos()->emRegistro()->whereKey($projeto->id)->count());

        $projeto->moverPara(null);
        $this->assertSame('analise_inpi', $projeto->fresh()->etapaRegistro());
    }

    public function test_banco_recusa_etapa_de_registro_invalida(): void
    {
        $this->expectException(QueryException::class);
        DB::table('projetos')->where('nome', 'Identifica foto')->update(['etapa_registro' => 'arquivado']);
    }

    public function test_etapa_do_registro_nao_entra_por_atribuicao_em_massa(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        $projeto->fill(['etapa_registro' => 'registrado']);

        $this->assertNull($projeto->etapa_registro);
    }
}
