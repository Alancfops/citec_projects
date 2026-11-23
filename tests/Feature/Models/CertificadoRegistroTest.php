<?php

namespace Tests\Feature\Models;

use App\Models\Anexo;
use App\Models\Projeto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Certificado de registro do INPI: um anexo comum do projeto, apontado por projetos.certificado_anexo_id.
// Enviar de novo troca o arquivo no mesmo anexo; apagar o anexo deixa o projeto sem certificado.
class CertificadoRegistroTest extends TestCase
{
    private Projeto $projeto;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->projeto = $this->projetoChamado('Identifica foto'); // concluído nos dados de exemplo
    }

    private function pdf(string $nome = 'certificado.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($nome, 30, 'application/pdf');
    }

    public function test_guardar_certificado_cria_anexo_e_aponta_o_projeto(): void
    {
        $anexo = $this->projeto->guardarCertificado($this->pdf('Certificado INPI.pdf'));

        $this->assertSame($anexo->id, $this->projeto->fresh()->certificado_anexo_id);
        $this->assertSame('Certificado INPI.pdf', $anexo->nome);
        $this->assertTrue($anexo->projeto->is($this->projeto));
        Storage::disk('local')->assertExists($anexo->caminho);
        $this->assertTrue($this->projeto->fresh()->certificado->is($anexo));
    }

    public function test_guardar_de_novo_substitui_o_mesmo_anexo_e_apaga_o_arquivo_antigo(): void
    {
        $primeiro = $this->projeto->guardarCertificado($this->pdf('v1.pdf'));
        $caminhoAntigo = $primeiro->caminho;

        $segundo = $this->projeto->fresh()->guardarCertificado($this->pdf('v2.pdf'));

        $this->assertSame($primeiro->id, $segundo->id);
        $this->assertSame('v2.pdf', $segundo->fresh()->nome);
        $this->assertSame(1, $this->projeto->anexos()->count());
        Storage::disk('local')->assertMissing($caminhoAntigo);
        Storage::disk('local')->assertExists($segundo->caminho);
    }

    public function test_guardar_de_novo_na_mesma_instancia_tambem_substitui(): void
    {
        $primeiro = $this->projeto->guardarCertificado($this->pdf('v1.pdf'));
        $segundo = $this->projeto->guardarCertificado($this->pdf('v2.pdf'));

        $this->assertSame($primeiro->id, $segundo->id);
        $this->assertSame(1, $this->projeto->anexos()->count());
    }

    public function test_instancia_desatualizada_nao_cria_um_segundo_certificado(): void
    {
        $desatualizada = $this->projeto->fresh(); // carregada antes de outra pessoa enviar o primeiro
        $primeiro = $this->projeto->guardarCertificado($this->pdf('v1.pdf'));

        $segundo = $desatualizada->guardarCertificado($this->pdf('v2.pdf'));

        $this->assertSame($primeiro->id, $segundo->id);
        $this->assertSame(1, $this->projeto->anexos()->count());
        Storage::disk('local')->assertMissing($primeiro->caminho);
    }

    public function test_guardar_certificado_grava_so_a_coluna_do_certificado(): void
    {
        $this->projeto->nome = 'Mudado na memória, sem salvar';

        $this->projeto->guardarCertificado($this->pdf());

        $this->assertSame('Identifica foto', $this->projeto->fresh()->nome);
        $this->assertNotNull($this->projeto->fresh()->certificado_anexo_id);
    }

    public function test_apagar_o_anexo_limpa_o_certificado(): void
    {
        $anexo = $this->projeto->guardarCertificado($this->pdf());

        $anexo->delete();

        $this->assertNull($this->projeto->fresh()->certificado_anexo_id);
    }

    public function test_fase_registro_atual(): void
    {
        $emAndamento = Projeto::where('status', 'em_andamento')->firstOrFail();
        $this->assertNull($emAndamento->faseRegistroAtual());

        $this->assertNull($this->projeto->etapa_registro);
        $this->assertSame('envio_documentacao', $this->projeto->faseRegistroAtual());

        $this->projeto->moverRegistroPara('analise_inpi');
        $this->assertSame('analise_inpi', $this->projeto->faseRegistroAtual());
    }

    public function test_eh_certificado_registro(): void
    {
        $certificado = $this->projeto->guardarCertificado($this->pdf());
        $outro = $this->projeto->anexarArquivo($this->pdf('outro.pdf'));

        $this->assertTrue($certificado->ehCertificadoRegistro());
        $this->assertFalse($outro->ehCertificadoRegistro());
    }

    public function test_certificado_nao_entra_por_atribuicao_em_massa(): void
    {
        $anexo = $this->projeto->anexarArquivo($this->pdf());

        $this->projeto->fill(['certificado_anexo_id' => $anexo->id])->save();

        $this->assertNull($this->projeto->fresh()->certificado_anexo_id);
    }
}
