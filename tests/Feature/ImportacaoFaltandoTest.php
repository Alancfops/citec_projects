<?php

namespace Tests\Feature;

use App\Livewire\ImportarProjetos;
use App\Planilhas\ImportadorProjetos;
use App\Planilhas\ResultadoImportacao;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

// Linha que ainda não foi preenchida por completo (sem o nome do projeto) não é erro: aparece na prévia como
// "faltando dados", com quem é e o que falta, e não é importada.
class ImportacaoFaltandoTest extends TestCase
{
    // Modelo da professora (como "TCC 2026-2.xlsx"), com dados fictícios.
    private const CABECALHO_TCC = ['ALUNO', 'TIPO', 'TÍTULO', 'ORIENTADOR'];

    private function analisar(array $linhas): ResultadoImportacao
    {
        return (new ImportadorProjetos)->analisar($this->quadroDoSemestre('2026.2'), $linhas);
    }

    public function test_linha_so_com_o_aluno_fica_faltando_titulo_tipo_e_orientador(): void
    {
        $resultado = $this->analisar([self::CABECALHO_TCC, ['Maria Souza', '', '', '']]);

        $this->assertSame([], $resultado->erros);
        $this->assertSame([], $resultado->novos);
        $this->assertSame([['linha' => 2, 'quem' => 'Maria Souza', 'faltam' => ['TÍTULO', 'TIPO', 'ORIENTADOR']]], $resultado->faltando);
    }

    public function test_linha_de_projeto_sem_titulo_fica_faltando_so_o_titulo(): void
    {
        $resultado = $this->analisar([self::CABECALHO_TCC, ['Pedro Reis', 'Projeto', '', 'Wagner']]);

        $this->assertSame([], $resultado->erros);
        $this->assertSame([['linha' => 2, 'quem' => 'Pedro Reis', 'faltam' => ['TÍTULO']]], $resultado->faltando);
    }

    public function test_quem_e_a_professora_quando_nao_ha_aluno_nem_dev(): void
    {
        $resultado = $this->analisar([['Projeto', 'Dev(s)', 'Professor(a)', 'Curso'], ['', '', 'Joana Prado', 'Direito']]);

        $this->assertSame([['linha' => 2, 'quem' => 'Joana Prado', 'faltam' => ['Projeto', 'Dev(s)']]], $resultado->faltando);
    }

    public function test_sem_ninguem_preenchido_quem_fica_nulo(): void
    {
        $resultado = $this->analisar([['Projeto', 'Curso'], ['', 'Direito']]);

        $this->assertSame([['linha' => 2, 'quem' => null, 'faltam' => ['Projeto']]], $resultado->faltando);
    }

    public function test_linha_vazia_continua_ignorada_e_projetos_completos_entram_como_antes(): void
    {
        $resultado = $this->analisar([self::CABECALHO_TCC,
            ['Ana Lima', 'Projeto', 'App X', 'Carlos'],
            ['', '', '', ''],
            ['Bia Rocha', 'Projeto', 'App Y', ''], // sem orientador: campo opcional, entra normalmente
            ['Caio Lins', '', '', ''],
        ]);

        $this->assertSame(['App X', 'App Y'], array_column(array_column($resultado->novos, 'atributos'), 'nome'));
        $this->assertSame([], $resultado->erros);
        $this->assertSame([5], array_column($resultado->faltando, 'linha'));
    }

    public function test_erro_de_verdade_continua_erro(): void
    {
        $resultado = $this->analisar([['Projeto', 'Status'], ['App Z', 'Quase lá'], ['', 'Concluído']]);

        $this->assertSame([['linha' => 2, 'mensagens' => ['Status: “Quase lá” não é um status válido']]], $resultado->erros);
        $this->assertSame([3], array_column($resultado->faltando, 'linha'));
    }

    public function test_linha_sem_nome_e_com_valor_invalido_e_erro(): void
    {
        $resultado = $this->analisar([['Projeto', 'Status'], ['', 'Quase lá']]);

        $this->assertSame([], $resultado->faltando);
        $this->assertSame([['linha' => 2, 'mensagens' => ['Projeto: não pode ficar em branco', 'Status: “Quase lá” não é um status válido']]], $resultado->erros);
    }

    public function test_tipo_invalido_sem_titulo_continua_erro(): void
    {
        $resultado = $this->analisar([self::CABECALHO_TCC, ['Ana Lima', 'Xyz', '', '']]);

        $this->assertSame([], $resultado->faltando);
        $this->assertSame([2], array_column($resultado->erros, 'linha'));
    }

    public function test_artigo_sem_titulo_continua_de_fora(): void
    {
        $resultado = $this->analisar([self::CABECALHO_TCC, ['Caio Lins', 'Artigo', '', '']]);

        $this->assertSame([], $resultado->faltando);
        $this->assertSame([], $resultado->erros);
    }

    public function test_tela_expoe_faltando_na_previa_sem_importar_e_recomecar_limpa(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $antes = $quadro->projetos()->count();
        $csv = "ALUNO;TIPO;TÍTULO;ORIENTADOR\nAna Lima;Projeto;App Novo;Carlos\nMaria Souza;;;\nPedro Reis;Projeto;;Wagner\n";

        $tela = Livewire::test(ImportarProjetos::class, ['quadro' => $quadro])
            ->set('arquivo', UploadedFile::fake()->createWithContent('tcc.csv', $csv))
            ->assertSet('etapa', 'previa')
            ->assertSet('erros', [])
            ->assertSet('faltando', [
                ['linha' => 3, 'quem' => 'Maria Souza', 'faltam' => ['TÍTULO', 'TIPO', 'ORIENTADOR']],
                ['linha' => 4, 'quem' => 'Pedro Reis', 'faltam' => ['TÍTULO']],
            ]);
        $this->assertCount(1, $tela->get('novos'));

        $tela->call('importar')->assertSet('importados', 1);
        $this->assertSame($antes + 1, $quadro->projetos()->count());

        $tela->call('recomecar')->assertSet('faltando', []);
    }
}
