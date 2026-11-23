<?php

namespace Tests\Feature\Models;

use App\Models\FotoHub;
use App\Models\Projeto;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Fotos do Hub de Aplicativos: logo e prints das telas do software registrado, que a API entrega ao site do Hub.
class FotoHubTest extends TestCase
{
    private Projeto $projeto;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(FotoHub::DISCO);
        $this->projeto = $this->projetoChamado('Identifica foto');
    }

    private function imagem(string $nome = 'tela.png'): UploadedFile
    {
        return UploadedFile::fake()->image($nome, 360, 720);
    }

    public function test_enviar_foto_guarda_o_arquivo_na_galeria(): void
    {
        $foto = $this->projeto->enviarFotoHub($this->imagem());

        $this->assertFalse($foto->logo);
        Storage::disk(FotoHub::DISCO)->assertExists($foto->caminho);
        $this->assertStringStartsWith("fotos-hub/{$this->projeto->id}/", $foto->caminho);
        $this->assertSame([$foto->id], $this->projeto->galeriaHub()->pluck('id')->all());
        $this->assertNull($this->projeto->logoHub);
    }

    public function test_galeria_tem_limite(): void
    {
        for ($i = 0; $i < FotoHub::MAXIMO_GALERIA; $i++) {
            $this->projeto->enviarFotoHub($this->imagem());
        }

        $this->expectException(\DomainException::class);
        $this->projeto->enviarFotoHub($this->imagem());
    }

    public function test_trocar_logo_substitui_a_anterior_e_apaga_o_arquivo(): void
    {
        $antiga = $this->projeto->trocarLogoHub($this->imagem('logo1.png'));
        $nova = $this->projeto->trocarLogoHub($this->imagem('logo2.png'));

        $this->assertTrue($nova->logo);
        $this->assertSame($nova->id, $this->projeto->fresh()->logoHub->id);
        $this->assertModelMissing($antiga);
        Storage::disk(FotoHub::DISCO)->assertMissing($antiga->caminho);
        $this->assertSame(0, $this->projeto->galeriaHub()->count(), 'a logo não entra na galeria');
    }

    public function test_banco_recusa_duas_logos_no_mesmo_projeto(): void
    {
        $this->projeto->trocarLogoHub($this->imagem());

        $this->expectException(QueryException::class);
        DB::table('fotos_hub')->insert(['projeto_id' => $this->projeto->id, 'caminho' => 'x.png', 'tamanho' => 1, 'logo' => true]);
    }

    public function test_remover_foto_apaga_o_arquivo(): void
    {
        $foto = $this->projeto->enviarFotoHub($this->imagem());

        $foto->delete();

        Storage::disk(FotoHub::DISCO)->assertMissing($foto->caminho);
    }

    public function test_excluir_o_projeto_apaga_as_fotos(): void
    {
        $foto = $this->projeto->enviarFotoHub($this->imagem());
        $logo = $this->projeto->trocarLogoHub($this->imagem());

        $this->projeto->delete();

        $this->assertSame(0, FotoHub::count());
        Storage::disk(FotoHub::DISCO)->assertMissing([$foto->caminho, $logo->caminho]);
    }

    public function test_no_hub_so_registrado_com_logo_e_ao_menos_uma_foto(): void
    {
        $noHub = fn () => Projeto::noHub()->pluck('nome')->all();

        $this->projeto->trocarLogoHub($this->imagem());
        $this->projeto->enviarFotoHub($this->imagem());
        $this->assertSame([], $noHub(), 'ainda não registrado');

        $this->projeto->moverRegistroPara('registrado');
        $this->assertSame(['Identifica foto'], $noHub());
        $this->assertTrue($this->projeto->fresh()->estaNoHub());

        $this->projeto->galeriaHub()->get()->each->delete();
        $this->assertSame([], $noHub(), 'sem foto na galeria');
        $this->assertFalse($this->projeto->fresh()->estaNoHub());

        $this->projeto->enviarFotoHub($this->imagem());
        $this->projeto->logoHub->delete();
        $this->assertSame([], $noHub(), 'sem logo');
    }

    public function test_reaberto_sai_do_hub(): void
    {
        $this->projeto->trocarLogoHub($this->imagem());
        $this->projeto->enviarFotoHub($this->imagem());
        $this->projeto->moverRegistroPara('registrado');

        DB::table('projetos')->where('id', $this->projeto->id)->update(['status' => 'em_andamento']);

        $this->assertSame([], Projeto::noHub()->pluck('nome')->all());
    }
}
