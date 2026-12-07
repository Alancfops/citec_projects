<?php

namespace Tests\Feature\Telas;

use App\Livewire\AnexosProjeto;
use App\Models\Projeto;
use App\Models\Usuario;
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

    // --- Apelido do arquivo (16/11/2026) ---

    public function test_arquivo_ganha_apelido_e_mostra_o_nome_original_embaixo(): void
    {
        $anexo = $this->projeto->anexarArquivo($this->pdf('2026-11-16_contrato_assinado_versao_final_revisada.pdf'));

        $this->tela()->call('apelidar', $anexo->id)->assertSet('apelidando', $anexo->id)
            ->set('apelido', '  Contrato  ')->call('salvarApelido')
            ->assertSet('apelidando', null)
            ->assertSee('Contrato')->assertSee('2026-11-16_contrato_assinado_versao_final_revisada.pdf');

        $anexo->refresh();
        $this->assertSame('Contrato', $anexo->apelido);
        $this->assertSame('Contrato', $anexo->rotulo());
        $this->assertSame('PDF', $anexo->rotuloTipo());
        // O download continua com o nome original (com a extensão).
        $this->get(route('anexos.show', $anexo))->assertHeader('content-disposition', 'inline; filename=2026-11-16_contrato_assinado_versao_final_revisada.pdf');
    }

    public function test_apelido_vazio_volta_ao_nome_do_arquivo(): void
    {
        $anexo = $this->projeto->anexarArquivo($this->pdf('ata.pdf'));
        $anexo->apelidar('Ata da reunião');

        $this->tela()->call('apelidar', $anexo->id)->assertSet('apelido', 'Ata da reunião')
            ->set('apelido', '   ')->call('salvarApelido');

        $this->assertNull($anexo->fresh()->apelido);
        $this->assertSame('ata.pdf', $anexo->fresh()->rotulo());
    }

    public function test_apelido_muito_longo_e_recusado(): void
    {
        $anexo = $this->projeto->anexarArquivo($this->pdf());

        $this->tela()->call('apelidar', $anexo->id)->set('apelido', str_repeat('a', 256))->call('salvarApelido')
            ->assertHasErrors('apelido');
        $this->assertNull($anexo->fresh()->apelido);
    }

    public function test_substituir_o_arquivo_mantem_o_apelido(): void
    {
        $anexo = $this->projeto->anexarArquivo($this->pdf('v1.pdf'));
        $anexo->apelidar('Manual');

        $anexo->substituirArquivo($this->pdf('v2.pdf'));

        $this->assertSame('Manual', $anexo->fresh()->rotulo());
        $this->assertSame('v2.pdf', $anexo->fresh()->nome);
    }

    public function test_link_nao_tem_apelido_de_arquivo_e_anexo_de_outro_projeto_e_ignorado(): void
    {
        $link = $this->projeto->anexarLink('https://exemplo.com', 'Site');
        $deOutro = $this->projetoChamado('S/N')->anexarArquivo($this->pdf());

        $this->tela()->call('apelidar', $link->id)->assertSet('apelidando', null)
            ->call('apelidar', $deOutro->id)->assertSet('apelidando', null);
    }

    public function test_quem_nao_anexa_nao_apelida(): void
    {
        $anexo = $this->projeto->anexarArquivo($this->pdf());
        $this->entrarComo('ana.souza@cesmac.edu.br'); // tem anexos: apelida
        $this->tela()->call('apelidar', $anexo->id)->assertSet('apelidando', $anexo->id);

        $visitante = new Usuario(['nome' => 'Visitante', 'email' => 'v@parceiro.com.br', 'perfil' => 'personalizado', 'permissoes' => ['ver_quadro']]);
        $visitante->forceFill(['password' => 'citec12345', 'trocar_senha' => false])->save();
        $this->actingAs($visitante);
        $this->tela()->call('apelidar', $anexo->id)->assertForbidden();
        $this->tela()->assertDontSeeHtml("apelidar({$anexo->id})");
    }

    // --- Certificado de registro (23/11/2026) ---

    private function entrarComoDesenvolvedor(): Usuario
    {
        $this->projeto->update(['logins_texto' => '2021104455']);
        $usuario = Usuario::criar(['nome' => 'Aluno', 'perfil' => 'desenvolvedor', 'login_cesmac' => '2021104455']);
        $this->actingAs($usuario);

        return $usuario;
    }

    public function test_desenvolvedor_nao_remove_nem_substitui_nem_apelida_o_certificado(): void
    {
        $certificado = $this->projeto->guardarCertificado($this->pdf('certificado.pdf'));
        $this->entrarComoDesenvolvedor();

        $this->tela()->call('remover', $certificado->id)->assertForbidden();
        $this->tela()->call('substituir', $certificado->id)->assertForbidden();
        $this->tela()->call('apelidar', $certificado->id)->assertForbidden();

        $this->assertNotNull($certificado->fresh());
        $this->assertSame($certificado->id, $this->projeto->fresh()->certificado_anexo_id);
    }

    public function test_desenvolvedor_ainda_remove_anexo_comum(): void
    {
        $this->projeto->guardarCertificado($this->pdf('certificado.pdf'));
        $comum = $this->projeto->anexarArquivo($this->pdf('comum.pdf'));
        $this->entrarComoDesenvolvedor();

        $this->tela()->call('remover', $comum->id)->assertOk();

        $this->assertNull($comum->fresh());
    }

    public function test_citec_remove_o_certificado_e_o_projeto_fica_sem(): void
    {
        $certificado = $this->projeto->guardarCertificado($this->pdf('certificado.pdf'));

        $this->tela()->call('remover', $certificado->id);

        $this->assertNull($certificado->fresh());
        $this->assertNull($this->projeto->fresh()->certificado_anexo_id);
    }

    public function test_lista_de_anexos_redesenha_quando_o_certificado_chega(): void
    {
        $tela = $this->tela()->assertDontSee('certificado.pdf');
        $this->projeto->guardarCertificado($this->pdf('certificado.pdf'));

        $tela->dispatch('certificado-registro-enviado')->assertSee('certificado.pdf');
    }
}
