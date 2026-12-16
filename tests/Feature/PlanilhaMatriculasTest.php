<?php

namespace Tests\Feature;

use App\Planilhas\ImportadorProjetos;
use Tests\TestCase;

// A coluna "Matrículas" da planilha (16/11/2026): liga o projeto ao login CESMAC dos devs e do cliente,
// como o campo "Acesso CESMAC" do formulário. Só vale para a CITEC (Gate matriculas; matrícula é dado pessoal).
class PlanilhaMatriculasTest extends TestCase
{
    private function analisar(array $linhas, bool $comMatriculas = true)
    {
        return (new ImportadorProjetos)->analisar($this->quadroDoSemestre('2026.2'), $linhas, $comMatriculas);
    }

    private function linhasCsv(string $conteudo): array
    {
        return array_map(fn ($linha) => str_getcsv($linha, ';', '"', ''), preg_split('/\r?\n/', trim(substr($conteudo, 3))));
    }

    // --- Importação ---

    public function test_le_a_coluna_matriculas_por_varios_nomes(): void
    {
        foreach (['Matrículas', 'Matrícula', 'Login CESMAC', 'Acesso CESMAC'] as $titulo) {
            $resultado = $this->analisar([['Projeto', $titulo], ['App novo', '2021104455; Ana.Cliente']]);

            $this->assertSame('2021104455, ana.cliente', $resultado->novos[0]['atributos']['logins_texto'], $titulo);
            $this->assertContains(['titulo' => $titulo, 'campo' => 'Matrículas'], $resultado->colunasLidas);
        }
    }

    public function test_importa_o_projeto_ja_ligado_as_matriculas(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $resultado = $this->analisar([['Projeto', 'Matrículas'], ['App novo', '2021104455, 2021108821']]);

        (new ImportadorProjetos)->importar($quadro, $resultado->novos, $resultado->atualizados);

        $this->assertSame(['2021104455', '2021108821'], $quadro->projetos()->where('nome', 'App novo')->first()->logins_cesmac);
    }

    public function test_linhas_do_mesmo_projeto_juntam_as_matriculas(): void
    {
        $resultado = $this->analisar([['Projeto', 'Dev(s)', 'Matrículas'], ['App novo', 'Ana', '2021104455'], ['App novo', 'Bia', '2021108821, 2021104455']]);

        $this->assertCount(1, $resultado->novos);
        $this->assertSame('2021104455, 2021108821', $resultado->novos[0]['atributos']['logins_texto']);
    }

    public function test_projeto_que_ja_existe_ganha_as_matriculas_que_faltam(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $biomed = $this->projetoChamado('Biomedcells 2.0');
        $biomed->update(['logins_texto' => '2021104455']);

        $resultado = $this->analisar([['Projeto', 'Matrículas'], ['Biomedcells 2.0', '2021104455, 2021108821']]);

        $this->assertSame([['linhas' => [2], 'id' => $biomed->id, 'nome' => 'Biomedcells 2.0', 'devs' => [], 'logins' => ['2021108821'], 'campos' => [], 'preenchidos' => []]], $resultado->atualizados);
        (new ImportadorProjetos)->importar($quadro, $resultado->novos, $resultado->atualizados);
        $this->assertSame(['2021104455', '2021108821'], $biomed->fresh()->logins_cesmac);
    }

    public function test_projeto_que_ja_tem_as_matriculas_fica_como_existente(): void
    {
        $this->projetoChamado('Biomedcells 2.0')->update(['logins_texto' => '2021104455']);

        $resultado = $this->analisar([['Projeto', 'Matrículas'], ['Biomedcells 2.0', '2021104455']]);

        $this->assertSame([], $resultado->atualizados);
        $this->assertCount(1, $resultado->existentes);
    }

    public function test_email_cesmac_na_coluna_matriculas_vira_o_login(): void
    {
        $resultado = $this->analisar([['Projeto', 'Matrículas'], ['App novo', 'Alan.Farias@cesmac.edu.br; 2021104455']]);

        $this->assertSame([], $resultado->erros);
        $this->assertSame('alan.farias, 2021104455', $resultado->novos[0]['atributos']['logins_texto']);
    }

    public function test_matricula_invalida_vira_erro_da_linha(): void
    {
        $resultado = $this->analisar([['Projeto', 'Matrículas'], ['App novo', '2021104455, ana@cesmac']]);

        $this->assertSame([], $resultado->novos);
        $this->assertSame(['Matrículas: tem login que não é matrícula, usuário nem e-mail @cesmac.edu.br: ana@cesmac'], $resultado->erros[0]['mensagens']);
    }

    public function test_sem_a_permissao_de_matriculas_a_coluna_e_ignorada(): void
    {
        $resultado = $this->analisar([['Projeto', 'Matrículas'], ['App novo', '2021104455']], comMatriculas: false);

        $this->assertArrayNotHasKey('logins_texto', array_filter($resultado->novos[0]['atributos']));
        $this->assertSame(['Matrículas'], $resultado->colunasIgnoradas);
    }

    // --- Exportação e modelo ---

    public function test_exportacao_da_citec_traz_as_matriculas(): void
    {
        $this->projetoChamado('Biomedcells 2.0')->update(['logins_texto' => '2021104455, ana.cliente']);
        $quadro = $this->quadroDoSemestre('2026.2');

        $linhas = $this->linhasCsv($this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv']))->streamedContent());

        $coluna = array_search('Matrículas', $linhas[1], true);
        $this->assertNotFalse($coluna);
        $biomed = collect($linhas)->first(fn ($linha) => ($linha[1] ?? '') === 'Biomedcells 2.0');
        $this->assertSame('2021104455, ana.cliente', $biomed[$coluna]);
    }

    public function test_exportacao_fora_da_citec_nao_traz_as_matriculas(): void
    {
        $this->entrarComo('ana.souza@cesmac.edu.br'); // Professora de TCC: edita projetos, mas matrícula é só da CITEC
        $quadro = $this->quadroDoSemestre('2026.2');

        $linhas = $this->linhasCsv($this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv']))->streamedContent());
        $this->assertNotContains('Matrículas', $linhas[1]);

        $modelo = $this->linhasCsv($this->get(route('importacao.modelo', ['formato' => 'csv']))->streamedContent());
        $this->assertNotContains('Matrículas', $modelo[0]);
    }

    public function test_modelo_da_citec_tem_a_coluna_matriculas(): void
    {
        $modelo = $this->linhasCsv($this->get(route('importacao.modelo', ['formato' => 'csv']))->streamedContent());

        $this->assertContains('Matrículas', $modelo[0]);
        $this->assertCount(count($modelo[0]), $modelo[1], 'o exemplo tem um valor por coluna');
    }
}
