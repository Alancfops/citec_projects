<?php

namespace Tests\Feature\Telas;

use App\Livewire\FotosHub;
use App\Models\FotoHub;
use App\Models\Projeto;
use App\Support\PreviaAcessos;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

// Seção "Fotos do Hub" na janela do projeto (a lógica; a tela vem depois): logo, galeria e o que falta
// para o projeto aparecer no Hub de Aplicativos.
class FotosHubTest extends TestCase
{
    private Projeto $projeto;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(FotoHub::DISCO);
        $this->projeto = $this->projetoChamado('Identifica foto');
    }

    private function tela()
    {
        return Livewire::test(FotosHub::class, ['projeto' => $this->projeto]);
    }

    private function imagem(string $nome = 'tela.png'): UploadedFile
    {
        return UploadedFile::fake()->image($nome, 360, 720);
    }

    public function test_so_a_citec_tem_a_permissao(): void
    {
        $this->assertArrayHasKey('fotos_hub', PreviaAcessos::PERMISSOES);
        $comPermissao = array_column(array_filter(PreviaAcessos::perfis(), fn ($perfil) => in_array('fotos_hub', $perfil['permissoes'], true)), 'id');
        $this->assertSame(['citec'], $comPermissao);
    }

    public function test_renderiza_a_secao_do_projeto(): void
    {
        $this->assertSeletor($this->tela()->html(), "#fotos-hub-{$this->projeto->id}", 1);
    }

    public function test_enviar_varias_fotos_entram_na_galeria(): void
    {
        $tela = $this->tela()->set('fotos', [$this->imagem('a.png'), $this->imagem('b.jpg')])->assertHasNoErrors();

        $this->assertSame(2, $this->projeto->galeriaHub()->count());
        $tela->assertSet('fotos', [])
            ->assertViewHas('galeria', fn ($galeria) => $galeria->count() === 2)
            ->assertViewHas('restantes', FotoHub::MAXIMO_GALERIA - 2);
    }

    public function test_recusa_arquivo_que_nao_e_imagem_e_nao_guarda_nenhum(): void
    {
        $this->tela()->set('fotos', [$this->imagem(), UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])
            ->assertHasErrors('fotos.1')->assertSet('fotos', []);

        $this->assertSame(0, $this->projeto->galeriaHub()->count());
    }

    public function test_recusa_imagem_grande_demais(): void
    {
        $grande = UploadedFile::fake()->image('grande.png')->size(FotoHub::MAXIMO_KB + 1);

        $this->tela()->set('fotos', [$grande])->assertHasErrors('fotos.0');
        $this->assertSame(0, $this->projeto->galeriaHub()->count());
    }

    public function test_nao_passa_do_limite_da_galeria(): void
    {
        for ($i = 0; $i < FotoHub::MAXIMO_GALERIA - 1; $i++) {
            $this->projeto->enviarFotoHub($this->imagem());
        }

        $this->tela()->set('fotos', [$this->imagem(), $this->imagem()])->assertHasErrors('fotos')->assertSet('fotos', []);
        $this->assertSame(FotoHub::MAXIMO_GALERIA - 1, $this->projeto->galeriaHub()->count());

        $this->tela()->set('fotos', [$this->imagem()])->assertHasNoErrors()->assertViewHas('restantes', 0);
        $this->assertSame(FotoHub::MAXIMO_GALERIA, $this->projeto->galeriaHub()->count());
    }

    public function test_logo_entra_e_troca_a_anterior(): void
    {
        $tela = $this->tela()->set('logo', $this->imagem('logo1.png'))->assertHasNoErrors()->assertSet('logo', null);
        $antiga = $this->projeto->fresh()->logoHub;

        $tela->set('logo', $this->imagem('logo2.png'))->assertHasNoErrors();

        $nova = $this->projeto->fresh()->logoHub;
        $this->assertNotSame($antiga->id, $nova->id);
        $this->assertModelMissing($antiga);
        $tela->assertViewHas('logoAtual', fn ($logo) => $logo->id === $nova->id);
    }

    public function test_logo_que_nao_e_imagem_e_recusada(): void
    {
        $this->tela()->set('logo', UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'))
            ->assertHasErrors('logo')->assertSet('logo', null);

        $this->assertNull($this->projeto->fresh()->logoHub);
    }

    public function test_remover_so_foto_deste_projeto(): void
    {
        $foto = $this->projeto->enviarFotoHub($this->imagem());
        $outra = $this->projetoChamado('AgilPlack')->enviarFotoHub($this->imagem());

        $this->tela()->call('remover', $outra->id)->call('remover', $foto->id);

        $this->assertModelMissing($foto);
        $this->assertModelExists($outra);
        Storage::disk(FotoHub::DISCO)->assertMissing($foto->caminho);
    }

    public function test_mostra_o_que_falta_para_aparecer_no_hub(): void
    {
        $this->tela()->assertViewHas('registrado', false)->assertViewHas('noHub', false)
            ->assertViewHas('logoAtual', null)->assertViewHas('restantes', FotoHub::MAXIMO_GALERIA);

        $this->projeto->moverRegistroPara('registrado');
        $this->projeto->trocarLogoHub($this->imagem());
        $this->tela()->assertViewHas('registrado', true)->assertViewHas('noHub', false);

        $this->projeto->enviarFotoHub($this->imagem());
        $this->tela()->assertViewHas('noHub', true);
    }

    public function test_conta_sem_a_permissao_e_recusada(): void
    {
        $foto = $this->projeto->enviarFotoHub($this->imagem());
        $this->entrarComo('ana.souza@cesmac.edu.br'); // Professora de TCC

        $this->tela()->call('remover', $foto->id)->assertForbidden();
        // O envio é recusado antes de o arquivo chegar à pasta temporária.
        $arquivo = [['name' => 'tela.png', 'size' => 1000, 'type' => 'image/png']];
        $this->tela()->call('_startUpload', 'fotos', $arquivo, true)->assertForbidden();
        $this->tela()->call('_startUpload', 'logo', $arquivo, false)->assertForbidden();

        $this->assertModelExists($foto);
        $this->assertSame(1, $this->projeto->fotosHub()->count());
    }

    // --- Tela ---

    public function test_secao_aparece_na_janela_so_de_projeto_concluido(): void
    {
        $this->assertSeletor($this->get("/?projeto={$this->projeto->id}")->getContent(), "#fotos-hub-{$this->projeto->id}", 1);

        $emAndamento = $this->projeto->quadro->projetos()->where('status', '!=', 'concluido')->first();
        $this->assertSeletor($this->get("/?projeto={$emAndamento->id}")->getContent(), "#fotos-hub-{$emAndamento->id}", 0);
    }

    public function test_secao_some_para_conta_sem_a_permissao(): void
    {
        $this->entrarComo('ana.souza@cesmac.edu.br'); // Professora de TCC: vê o projeto, não as fotos do Hub

        $html = $this->get("/?projeto={$this->projeto->id}")->assertOk()->getContent();
        $this->assertSeletor($html, '#registro-software', 1);
        $this->assertSeletor($html, "#fotos-hub-{$this->projeto->id}", 0);
    }

    public function test_diz_o_que_falta_para_aparecer_no_hub(): void
    {
        $this->assertSeletor($this->tela()->html(), '[data-falta]', 1, 'Para aparecer no Hub falta: registro no INPI concluído, logo e ao menos uma foto.');

        $this->projeto->moverRegistroPara('registrado');
        $this->assertSeletor($this->tela()->html(), '[data-falta]', 1, 'Para aparecer no Hub falta: logo e ao menos uma foto.');

        $this->projeto->trocarLogoHub($this->imagem());
        $html = $this->tela()->html();
        $this->assertSeletor($html, '[data-falta]', 1, 'Para aparecer no Hub falta: ao menos uma foto.');
        $this->assertSeletor($html, '[data-no-hub]', 0);
    }

    public function test_selo_quando_aparece_no_hub(): void
    {
        $this->projeto->moverRegistroPara('registrado');
        $this->projeto->trocarLogoHub($this->imagem());
        $this->projeto->enviarFotoHub($this->imagem());

        $html = $this->tela()->html();
        $this->assertSeletor($html, '[data-no-hub]', 1, 'Aparece no Hub de Aplicativos');
        $this->assertSeletor($html, '[data-falta]', 0);
    }

    public function test_vazio_mostra_os_limites_e_os_envios(): void
    {
        $html = $this->tela()->html();
        $id = $this->projeto->id;

        $this->assertSeletor($html, '[data-contador]', 1, '0 de '.FotoHub::MAXIMO_GALERIA);
        $this->assertSeletor($html, "label[for=fotos-hub-fotos-{$id}]", 1, '/\+ Fotos/');
        $this->assertSeletor($html, "#fotos-hub-fotos-{$id}[wire\\:model=fotos][multiple][accept='.png,.jpg,.jpeg,.webp']", 1);
        $this->assertSeletor($html, "label[for=fotos-hub-logo-{$id}]", 1, '/Enviar logo/');
        $this->assertSeletor($html, "#fotos-hub-logo-{$id}[wire\\:model=logo]:not([multiple])", 1);
        $this->assertSeletor($html, 'img', 0);
        $this->assertSeletor($html, 'p', null, '/Nenhuma foto\. Envie até 10 prints .* de até 5 MB cada\./');
    }

    public function test_miniaturas_apontam_para_a_rota_das_fotos(): void
    {
        $logo = $this->projeto->trocarLogoHub($this->imagem());
        $fotos = [$this->projeto->enviarFotoHub($this->imagem()), $this->projeto->enviarFotoHub($this->imagem())];
        $html = $this->tela()->html();

        $this->assertSame(route('fotos-hub.show', $logo), $this->assertSeletor($html, 'img[data-logo]', 1)->attr('src'));
        $this->assertSeletor($html, "label[for=fotos-hub-logo-{$this->projeto->id}]", 1, '/Trocar logo/');
        $this->assertSeletor($html, "button[wire\\:click='remover({$logo->id})'][data-confirmar]", 1, '/Remover logo/');

        $this->assertSeletor($html, '[data-contador]', 1, '2 de '.FotoHub::MAXIMO_GALERIA);
        foreach ($fotos as $i => $foto) {
            $n = $i + 1;
            $item = $this->assertSeletor($html, "#foto-hub-{$foto->id}", 1);
            $img = $item->filter('img');
            $this->assertSame(route('fotos-hub.show', $foto), $img->attr('src'));
            $this->assertSame("Foto {$n} de Identifica foto", $img->attr('alt'));
            $this->assertSeletor($item->html(), "button[wire\\:click='remover({$foto->id})'][data-confirmar]", 1, "Remover foto {$n}");
        }
    }

    public function test_galeria_cheia_esconde_o_envio_de_fotos(): void
    {
        for ($i = 0; $i < FotoHub::MAXIMO_GALERIA; $i++) {
            $this->projeto->enviarFotoHub($this->imagem());
        }
        $html = $this->tela()->html();

        $this->assertSeletor($html, '[data-contador]', 1, FotoHub::MAXIMO_GALERIA.' de '.FotoHub::MAXIMO_GALERIA);
        $this->assertSeletor($html, "#fotos-hub-fotos-{$this->projeto->id}", 0);
        $this->assertSeletor($html, 'label', 0, '/\+ Fotos/');
        $this->assertSeletor($html, 'span', null, 'Galeria cheia');
    }

    public function test_erros_aparecem_e_marcam_o_campo(): void
    {
        $id = $this->projeto->id;
        $html = $this->tela()->set('fotos', [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])->html();
        $this->assertSeletor($html, "#fotos-hub-erro-fotos-{$id} li", 1, 'Envie uma imagem (.png, .jpg, .jpeg, .webp).');
        $this->assertSeletor($html, "#fotos-hub-fotos-{$id}[aria-invalid=true][aria-describedby=fotos-hub-erro-fotos-{$id}]", 1);

        $html = $this->tela()->set('logo', UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'))->html();
        $this->assertSeletor($html, "#fotos-hub-erro-logo-{$id}", 1, 'Envie uma imagem (.png, .jpg, .jpeg, .webp).');
        $this->assertSeletor($html, "#fotos-hub-logo-{$id}[aria-invalid=true][aria-describedby=fotos-hub-erro-logo-{$id}]", 1);
    }

    public function test_aviso_de_envio_em_andamento(): void
    {
        $this->assertSeletor($this->tela()->html(), '[wire\\:loading][wire\\:target="fotos,logo"][role=status]', 1, 'Enviando fotos…');
    }
}
