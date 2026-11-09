<?php

namespace Tests\Feature\Models;

use App\Models\Projeto;
use Tests\TestCase;

// Regras do modo apresentação (TV): quem aparece, a etapa atual de cada projeto e os números do semestre.
class ApresentacaoTest extends TestCase
{
    public function test_nao_finalizados_ficam_fora_da_apresentacao(): void
    {
        $nomes = $this->quadroDoSemestre('2026.2')->projetos()->naApresentacao()->pluck('nome');

        $this->assertCount(11, $nomes);
        $this->assertNotContains('Sist. Gestor', $nomes);
    }

    public function test_apresentacao_segue_a_ordem_padrao_do_quadro(): void
    {
        $nomes = $this->quadroDoSemestre('2026.2')->projetos()->naApresentacao()->pluck('nome')->all();
        $esperado = $nomes;
        usort($esperado, fn ($a, $b) => strcmp($this->normalizar($a), $this->normalizar($b)));

        $this->assertSame($esperado, $nomes);
    }

    public function test_etapa_atual_e_a_primeira_nao_concluida(): void
    {
        $projeto = $this->projetoChamado('Badges p/ alunos Odont.');
        $this->assertSame('requisitos', $projeto->etapaAtual()->nome);

        $projeto->moverPara('validacao');
        $this->assertSame('validacao', $projeto->fresh()->etapaAtual()->nome);
    }

    public function test_concluido_nao_tem_etapa_atual(): void
    {
        $this->assertNull($this->projetoChamado('Identifica foto')->etapaAtual());
    }

    public function test_numeros_do_semestre(): void
    {
        $numeros = $this->quadroDoSemestre('2026.2')->numerosDaApresentacao();

        // 12 projetos menos o "Não finalizado"; os devs e cursos dele também não contam.
        $this->assertSame(['projetos' => 11, 'devs' => 6, 'cursos' => 7, 'registrados' => 0], $numeros);
    }

    public function test_devs_e_cursos_repetidos_contam_uma_vez_ignorando_caixa_e_acento(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $quadro->projetos()->save(new Projeto(['nome' => 'Extra', 'devs_texto' => 'ana souza, Novo Dev', 'curso_setor_solicitante' => ' nutricao ']));
        $quadro->projetos()->save(new Projeto(['nome' => 'Sem curso', 'curso_setor_solicitante' => '']));

        $numeros = $quadro->numerosDaApresentacao();

        $this->assertSame(13, $numeros['projetos']);
        $this->assertSame(7, $numeros['devs']);
        $this->assertSame(7, $numeros['cursos']);
    }

    public function test_registrados_no_inpi_contam_so_os_concluidos_na_ultima_etapa_do_registro(): void
    {
        $this->projetoChamado('Identifica foto')->moverRegistroPara('registrado');
        $this->projetoChamado('Frontend acessível p/ mulheres: formação técnica com WCAG')->moverRegistroPara('analise_inpi');

        $this->assertSame(1, $this->quadroDoSemestre('2026.2')->numerosDaApresentacao()['registrados']);
    }

    public function test_quadro_vazio_tem_numeros_zerados(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $quadro->projetos()->delete();

        $this->assertSame(['projetos' => 0, 'devs' => 0, 'cursos' => 0, 'registrados' => 0], $quadro->numerosDaApresentacao());
    }
}
