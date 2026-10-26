<?php

namespace Tests\Feature\Telas;

use App\Livewire\AnexosProjeto;
use App\Models\Projeto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

// Seção "Anexos" na janela do projeto: enviar arquivo, adicionar link, substituir e remover.
class AnexosTest extends TestCase
{
    private Projeto $projeto;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->projeto = $this->projetoChamado('Identifica foto');
    }

    private function tela()
    {
        return Livewire::test(AnexosProjeto::class, ['projeto' => $this->projeto]);
    }

    private function pdf(string $nome = 'documento.pdf', int $kb = 50): UploadedFile
    {
        return UploadedFile::fake()->create($nome, $kb, 'application/pdf');
    }

    public function test_janela_do_projeto_tem_a_secao_de_anexos(): void
    {
        $html = $this->get("/?projeto={$this->projeto->id}")->assertOk()->getContent();

        $this->assertSeletor($html, "#anexos-projeto-{$this->projeto->id} h3", 1, 'Anexos');
        $this->assertSeletor($html, "#anexos-projeto-{$this->projeto->id}", 1, '/Nenhum anexo/');
    }

    public function test_escolher_arquivo_ja_anexa(): void
    {
        $tela = $this->tela()->set('arquivo', $this->pdf('Termo.pdf'))->assertHasNoErrors();

        $anexo = $this->projeto->anexos()->sole();
        $this->assertSame('Termo.pdf', $anexo->nome);
        $link = $this->assertSeletor($tela->html(), "#anexo-{$anexo->id} a", null, '/Termo\.pdf/');
        $this->assertSame(route('anexos.show', $anexo), $link->first()->attr('href'));
        $this->assertSeletor($tela->html(), "#anexo-{$anexo->id}", 1, '/50 KB/');
        $tela->assertSet('arquivo', null);
    }

    public function test_recusa_tipo_de_arquivo_e_tamanho_fora_do_limite(): void
    {
        $this->tela()->set('arquivo', UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'))->assertHasErrors('arquivo')
            ->assertSet('arquivo', null);
        $this->tela()->set('arquivo', $this->pdf('grande.pdf', 20 * 1024 + 1))->assertHasErrors('arquivo');

        $this->assertSame(0, $this->projeto->anexos()->count());
    }

    public function test_adicionar_link(): void
    {
        $tela = $this->tela()->call('abrirLink')->assertSet('formularioLink', true)
            ->set('url', 'https://www.figma.com/file/abc')->set('nome', 'Protótipo')
            ->call('salvarLink')->assertHasNoErrors()->assertSet('formularioLink', false);

        $anexo = $this->projeto->anexos()->sole();
        $link = $this->assertSeletor($tela->html(), "#anexo-{$anexo->id} a[target=_blank]", 1, '/Protótipo/');
        $this->assertSame('https://www.figma.com/file/abc', $link->attr('href'));
        $this->assertSame('noopener noreferrer', $link->attr('rel'));
    }

    public function test_link_precisa_ser_endereco_http(): void
    {
        foreach (['', 'nao é link', 'javascript:alert(1)', 'ftp://servidor/arquivo'] as $invalido) {
            $this->tela()->call('abrirLink')->set('url', $invalido)->call('salvarLink')->assertHasErrors('url');
        }

        $this->assertSame(0, $this->projeto->anexos()->count());
    }

    public function test_substituir_arquivo(): void
    {
        $anexo = $this->projeto->anexarArquivo($this->pdf('v1.pdf'));

        $this->tela()->call('substituir', $anexo->id)->assertSet('substituindo', $anexo->id)
            ->set('substituto', $this->pdf('v2.pdf'))->assertHasNoErrors()->assertSet('substituindo', null);

        $this->assertSame('v2.pdf', $anexo->fresh()->nome);
        $this->assertSame(1, $this->projeto->anexos()->count());
    }

    public function test_substituir_link_vem_preenchido(): void
    {
        $anexo = $this->projeto->anexarLink('https://antigo.example', 'Drive');

        $this->tela()->call('substituir', $anexo->id)->assertSet('url', 'https://antigo.example')->assertSet('nome', 'Drive')
            ->set('url', 'https://novo.example')->call('salvarLink')->assertHasNoErrors();

        $this->assertSame('https://novo.example', $anexo->fresh()->url);
        $this->assertSame(1, $this->projeto->anexos()->count());
    }

    public function test_remover(): void
    {
        $anexo = $this->projeto->anexarArquivo($this->pdf());

        $tela = $this->tela();
        $botao = $this->assertSeletor($tela->html(), "#anexo-{$anexo->id} button[data-confirmar][data-confirmar-perigo]", 1, '/Remover/');
        $this->assertStringContainsString('documento.pdf', $botao->attr('data-confirmar'));
        $this->assertNull($botao->attr('wire:confirm'));
        $tela->call('remover', $anexo->id);

        $this->assertNull($anexo->fresh());
        Storage::disk('local')->assertMissing($anexo->caminho);
    }

    public function test_ignora_anexo_de_outro_projeto(): void
    {
        $outro = $this->projetoChamado('S/N')->anexarLink('https://outro.example', null);

        $this->tela()->call('substituir', $outro->id)->assertSet('substituindo', null)->call('remover', $outro->id);

        $this->assertNotNull($outro->fresh());
    }

    // --- Abrir o arquivo ---

    public function test_abrir_arquivo_entrega_o_conteudo_com_o_nome_original(): void
    {
        $anexo = $this->projeto->anexarArquivo(UploadedFile::fake()->createWithContent('Relatório final.pdf', '%PDF-1.4 conteúdo'));

        $resposta = $this->get(route('anexos.show', $anexo));

        $resposta->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('Relat', $resposta->headers->get('Content-Disposition'));
        $this->assertSame('%PDF-1.4 conteúdo', $resposta->streamedContent());
    }

    public function test_link_e_anexo_inexistente_nao_tem_arquivo_para_abrir(): void
    {
        $link = $this->projeto->anexarLink('https://a.example', null);

        $this->get(route('anexos.show', $link))->assertNotFound();
        $this->get('/anexos/999999')->assertNotFound();
    }
}
