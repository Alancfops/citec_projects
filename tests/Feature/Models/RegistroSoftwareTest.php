<?php

namespace Tests\Feature\Models;

use App\Models\RegistroSoftware;
use App\Registro\LeitorFormulario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MontaFormularioDocx;
use Tests\TestCase;

// Confirmar o formulário de registro: guarda os dados, completa os devs e anexa o arquivo.
class RegistroSoftwareTest extends TestCase
{
    use MontaFormularioDocx;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function aplicar(UploadedFile $arquivo)
    {
        $projeto = $this->projetoChamado('Identifica foto'); // concluído, dev "Bia Rocha"

        return $projeto->aplicarFormularioRegistro((new LeitorFormulario)->ler($arquivo->getRealPath()), $arquivo);
    }

    public function test_aplicar_grava_dados_troca_dev_e_anexa_o_arquivo(): void
    {
        $registro = $this->aplicar($this->formularioPreenchido([
            ['Bia Rocha Lima', '000.000.000-00', 'Estudante', 'bia@exemplo.com', '(82) 9999-0000'],
            ['Prof. Reis', '111.111.111-11', 'Professor', 'reis@exemplo.com', ''],
        ], 'form1.docx'));

        $projeto = $this->projetoChamado('Identifica foto');
        $this->assertSame(['Bia Rocha Lima'], $projeto->devs_responsaveis);
        $this->assertSame('Identifica Foto', $projeto->registroSoftware->nome_software);
        $this->assertSame('2026-02-03', $projeto->registroSoftware->data_criacao->format('Y-m-d'));
        $this->assertEquals([ // jsonb não guarda a ordem das chaves
            ['nome' => 'Bia Rocha Lima', 'qualificacao' => 'Estudante', 'dev' => true],
            ['nome' => 'Prof. Reis', 'qualificacao' => 'Professor', 'dev' => false],
        ], $projeto->registroSoftware->autores);
        $this->assertSame(['form1.docx'], $projeto->anexos->pluck('nome')->all());
        $this->assertSame($projeto->anexos->first()->id, $registro->anexo_id);
        Storage::disk('local')->assertExists($projeto->anexos->first()->caminho);
    }

    public function test_segundo_formulario_substitui_dados_e_anexo_mas_nao_os_outros_anexos(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        $projeto->anexarArquivo(UploadedFile::fake()->create('outro.pdf', 10, 'application/pdf'));
        $this->aplicar($this->formularioPreenchido([], 'form1.docx'));
        $caminhoAntigo = $projeto->registroSoftware()->first()->anexo->caminho;

        $this->aplicar($this->formularioPreenchido([], 'form2.docx', software: 'Identifica Foto 2'));

        $projeto->refresh();
        $this->assertSame(['outro.pdf', 'form2.docx'], $projeto->anexos->pluck('nome')->all());
        Storage::disk('local')->assertMissing($caminhoAntigo);
        $this->assertSame(1, $projeto->registroSoftware()->count());
        $this->assertSame('Identifica Foto 2', $projeto->registroSoftware->nome_software);
    }

    // Se o anexo do formulário foi removido pela lista de anexos, o próximo formulário entra como anexo novo.
    public function test_anexo_do_formulario_removido_a_mao_volta_como_novo(): void
    {
        $registro = $this->aplicar($this->formularioPreenchido([], 'form1.docx'));
        $registro->anexo->delete();

        $novo = $this->aplicar($this->formularioPreenchido([], 'form2.docx'));

        $this->assertSame(['form2.docx'], $this->projetoChamado('Identifica foto')->anexos->pluck('nome')->all());
        $this->assertNotNull($novo->anexo_id);
    }

    // Texto além do campo (instruções do modelo entre "Versão do código hash" e "Autores") não pode
    // estourar a coluna nem derrubar a confirmação.
    // Duas confirmações ao mesmo tempo esbarravam no unique(projeto_id) e davam erro 500. A gravação trava
    // a linha do projeto antes de procurar o registro: a segunda espera a primeira e substitui o formulário.
    // (Duas requisições de verdade não cabem num teste, que roda dentro de uma só transação.)
    public function test_aplicar_trava_o_projeto_antes_de_procurar_o_registro(): void
    {
        $consultas = [];
        DB::listen(function ($consulta) use (&$consultas) {
            $consultas[] = $consulta->sql;
        });

        $this->aplicar($this->formularioPreenchido([]));

        $trava = array_key_first(array_filter($consultas, fn ($sql) => preg_match('/from "projetos".*for update/i', $sql)));
        $busca = array_key_first(array_filter($consultas, fn ($sql) => preg_match('/from "registros_software"/i', $sql)));
        $this->assertNotNull($trava, 'o projeto não foi travado');
        $this->assertLessThan($busca, $trava);
    }

    // Conferido de novo com o projeto travado: excluído ou desconcluído depois da checagem da tela, nada
    // é gravado e o arquivo novo não fica no disco.
    public function test_aplicar_em_projeto_excluido_ou_desconcluido_nao_grava(): void
    {
        $arquivo = $this->formularioPreenchido([]);
        $lido = (new LeitorFormulario)->ler($arquivo->getRealPath());

        $desconcluido = $this->projetoChamado('Identifica foto');
        DB::table('projetos')->where('id', $desconcluido->id)->update(['status' => 'em_andamento']);
        $this->assertNull($desconcluido->aplicarFormularioRegistro($lido, $arquivo));

        $excluido = $this->projetoChamado('Identifica foto');
        DB::table('projetos')->where('id', $excluido->id)->delete();
        $this->assertNull($excluido->aplicarFormularioRegistro($lido, $arquivo));

        $this->assertSame(0, RegistroSoftware::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_textos_longos_cabem(): void
    {
        $arquivo = $this->formularioDocx(['Nome do Software: '.str_repeat('N', 400), 'Versão do código hash: SHA-512', str_repeat('instrução ', 60), 'Autores:']);

        $registro = $this->aplicar($arquivo);

        $this->assertSame(400, mb_strlen($registro->fresh()->nome_software));
    }
}
