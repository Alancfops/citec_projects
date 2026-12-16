<?php

namespace Tests\Feature\Models;

use App\Models\Anexo;
use App\Models\Projeto;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Anexos do projeto: arquivos (PDF e documentos) guardados no servidor e links. Cada um pode ser
// substituído (a versão antiga é descartada) ou removido.
class AnexoTest extends TestCase
{
    private Projeto $projeto;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->projeto = $this->projetoChamado('Identifica foto');
    }

    public function test_anexar_arquivo_guarda_no_disco_com_o_nome_original(): void
    {
        $anexo = $this->projeto->anexarArquivo(UploadedFile::fake()->create('Termo de cessão.pdf', 300, 'application/pdf'));

        $this->assertTrue($anexo->ehArquivo());
        $this->assertSame('Termo de cessão.pdf', $anexo->nome);
        $this->assertSame(300 * 1024, $anexo->tamanho);
        $this->assertStringStartsWith("anexos/{$this->projeto->id}/", $anexo->caminho);
        Storage::disk('local')->assertExists($anexo->caminho);
        $this->assertSame([$anexo->id], $this->projeto->anexos()->pluck('id')->all());
    }

    public function test_anexar_link_com_e_sem_nome(): void
    {
        $comNome = $this->projeto->anexarLink('https://github.com/citec/foto', 'Repositório');
        $semNome = $this->projeto->anexarLink('https://drive.google.com/x', '  ');

        $this->assertTrue($comNome->ehLink());
        $this->assertSame('Repositório', $comNome->rotulo());
        $this->assertNull($semNome->nome);
        $this->assertSame('https://drive.google.com/x', $semNome->rotulo());
    }

    public function test_anexos_em_ordem_de_chegada(): void
    {
        $primeiro = $this->projeto->anexarLink('https://a.example', null);
        $segundo = $this->projeto->anexarArquivo(UploadedFile::fake()->create('b.pdf', 1, 'application/pdf'));

        $this->assertSame([$primeiro->id, $segundo->id], $this->projeto->anexos()->pluck('id')->all());
    }

    public function test_substituir_arquivo_descarta_o_antigo(): void
    {
        $anexo = $this->projeto->anexarArquivo(UploadedFile::fake()->create('v1.pdf', 10, 'application/pdf'));
        $antigo = $anexo->caminho;

        $anexo->substituirArquivo(UploadedFile::fake()->create('v2.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'));

        $anexo->refresh();
        $this->assertSame('v2.docx', $anexo->nome);
        $this->assertSame(20 * 1024, $anexo->tamanho);
        Storage::disk('local')->assertMissing($antigo);
        Storage::disk('local')->assertExists($anexo->caminho);
    }

    public function test_substituir_link(): void
    {
        $anexo = $this->projeto->anexarLink('https://antigo.example', 'Protótipo');

        $anexo->substituirLink('https://novo.example', '');

        $anexo->refresh();
        $this->assertSame('https://novo.example', $anexo->url);
        $this->assertNull($anexo->nome);
    }

    public function test_tipo_nao_muda_ao_substituir(): void
    {
        $link = $this->projeto->anexarLink('https://a.example', null);

        $this->expectException(\InvalidArgumentException::class);
        $link->substituirArquivo(UploadedFile::fake()->create('a.pdf', 1, 'application/pdf'));
    }

    public function test_remover_apaga_o_arquivo(): void
    {
        $anexo = $this->projeto->anexarArquivo(UploadedFile::fake()->create('a.pdf', 1, 'application/pdf'));

        $anexo->delete();

        Storage::disk('local')->assertMissing($anexo->caminho);
        $this->assertSame(0, Anexo::count());
    }

    // Auditoria de 16/12/2026: o arquivo só sai do disco depois que a exclusão é gravada; se a transação
    // desfaz tudo, o anexo continua no banco e o arquivo continua no disco.
    public function test_exclusao_desfeita_mantem_o_arquivo(): void
    {
        $anexo = $this->projeto->anexarArquivo(UploadedFile::fake()->create('a.pdf', 1, 'application/pdf'));
        $outro = $this->projeto->anexarArquivo(UploadedFile::fake()->create('b.pdf', 1, 'application/pdf'));

        foreach ([fn () => $this->projeto->delete(), fn () => $anexo->delete()] as $excluir) {
            try {
                DB::transaction(function () use ($excluir) {
                    $excluir();
                    throw new \RuntimeException('falhou depois de excluir');
                });
            } catch (\RuntimeException) {
            }
        }

        $this->assertTrue(Projeto::whereKey($this->projeto->id)->exists());
        $this->assertSame(2, $this->projeto->anexos()->count());
        Storage::disk('local')->assertExists([$anexo->caminho, $outro->caminho]);
    }

    public function test_exclusao_gravada_apaga_os_arquivos_depois_do_commit(): void
    {
        $anexo = $this->projeto->anexarArquivo(UploadedFile::fake()->create('a.pdf', 1, 'application/pdf'));

        DB::transaction(function () use ($anexo) {
            $this->projeto->delete();
            Storage::disk('local')->assertExists($anexo->caminho); // ainda dentro da transação
        });

        Storage::disk('local')->assertMissing($anexo->caminho);
    }

    public function test_substituir_dentro_de_transacao_desfeita_mantem_o_arquivo_antigo(): void
    {
        $anexo = $this->projeto->anexarArquivo(UploadedFile::fake()->create('a.pdf', 1, 'application/pdf'));
        $antigo = $anexo->caminho;

        try {
            DB::transaction(function () use ($anexo) {
                $anexo->substituirArquivo(UploadedFile::fake()->create('b.pdf', 1, 'application/pdf'));
                throw new \RuntimeException('falhou depois de substituir');
            });
        } catch (\RuntimeException) {
        }

        Storage::disk('local')->assertExists($antigo);
        $this->assertSame($antigo, $anexo->fresh()->caminho);
    }

    public function test_apagar_o_projeto_apaga_os_anexos_e_os_arquivos(): void
    {
        $anexo = $this->projeto->anexarArquivo(UploadedFile::fake()->create('a.pdf', 1, 'application/pdf'));
        $this->projeto->anexarLink('https://a.example', null);

        $this->projeto->delete();

        Storage::disk('local')->assertMissing($anexo->caminho);
        $this->assertSame(0, Anexo::count());
    }

    public function test_transferir_de_semestre_leva_os_anexos(): void
    {
        $anexo = $this->projeto->anexarLink('https://a.example', null);

        $this->projeto->transferirPara($this->quadroDoSemestre('2026.1'));

        $this->assertSame($this->projeto->id, $anexo->fresh()->projeto_id);
    }

    public function test_tamanho_legivel(): void
    {
        $this->assertSame('512 B', (new Anexo)->forceFill(['tamanho' => 512])->tamanhoLegivel());
        $this->assertSame('300 KB', (new Anexo)->forceFill(['tamanho' => 300 * 1024])->tamanhoLegivel());
        $this->assertSame('2,5 MB', (new Anexo)->forceFill(['tamanho' => (int) (2.5 * 1024 * 1024)])->tamanhoLegivel());
    }

    public function test_banco_exige_url_no_link_e_caminho_no_arquivo(): void
    {
        $agora = now();
        $base = ['projeto_id' => $this->projeto->id, 'created_at' => $agora, 'updated_at' => $agora];

        foreach ([['tipo' => 'link', 'nome' => 'x'], ['tipo' => 'arquivo', 'nome' => 'x.pdf'], ['tipo' => 'outro', 'url' => 'https://a.example']] as $invalido) {
            try {
                DB::transaction(fn () => DB::table('anexos')->insert($base + $invalido));
                $this->fail('O banco aceitou um anexo inválido: '.json_encode($invalido));
            } catch (QueryException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
