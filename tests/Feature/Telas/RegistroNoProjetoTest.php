<?php

namespace Tests\Feature\Telas;

use App\Livewire\AnexosProjeto;
use App\Livewire\QuadroProjetos;
use App\Livewire\RegistroNoProjeto;
use App\Livewire\RegistroProjetos;
use App\Models\Anexo;
use App\Models\Projeto;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

// Linha "Registro de software" no cartão Etapas da janela do projeto (23/11/2026): as fases do INPI só
// para leitura e, na fase Registrado, o certificado (enviar/trocar com mudar_etapas_registro; baixar para
// quem vê o projeto).
class RegistroNoProjetoTest extends TestCase
{
    private const MATRICULA = '2021104455';

    private Projeto $projeto;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->projeto = $this->projetoChamado('Identifica foto'); // concluído, 2026.2 (vigente nos testes)
    }

    private function tela()
    {
        return Livewire::test(RegistroNoProjeto::class, ['projeto' => $this->projeto]);
    }

    private function pdf(string $nome = 'certificado.pdf', int $kb = 50): UploadedFile
    {
        return UploadedFile::fake()->create($nome, $kb, 'application/pdf');
    }

    private function entrarLigadoAoProjeto(string $perfil): Usuario
    {
        $this->projeto->update(['logins_texto' => self::MATRICULA]);
        $usuario = Usuario::criar(['nome' => 'Ligado', 'perfil' => $perfil, 'login_cesmac' => self::MATRICULA]);
        $this->actingAs($usuario);

        return $usuario;
    }

    // --- Enviar e trocar o certificado ---

    public function test_citec_envia_o_certificado(): void
    {
        $this->projeto->moverRegistroPara('registrado');

        $this->tela()->set('arquivo', $this->pdf('Certificado INPI.pdf'))->assertHasNoErrors()
            ->assertDispatched('certificado-registro-enviado')->assertSet('arquivo', null);

        $certificado = $this->projeto->fresh()->certificado;
        $this->assertSame('Certificado INPI.pdf', $certificado->nome);
        Storage::disk('local')->assertExists($certificado->caminho);
    }

    public function test_equipe_de_registro_troca_o_certificado(): void
    {
        $this->entrarComo('marina.costa@cesmac.edu.br'); // Equipe de registro
        $antigo = $this->projeto->guardarCertificado($this->pdf('v1.pdf'));

        $this->tela()->set('arquivo', $this->pdf('v2.pdf'))->assertHasNoErrors();

        $this->assertSame($antigo->id, $this->projeto->fresh()->certificado_anexo_id);
        $this->assertSame('v2.pdf', $antigo->fresh()->nome);
        Storage::disk('local')->assertMissing($antigo->caminho);
    }

    public function test_cliente_e_desenvolvedor_nao_enviam(): void
    {
        foreach (['cliente', 'desenvolvedor'] as $perfil) {
            $this->entrarLigadoAoProjeto($perfil);
            // O envio é recusado antes de o arquivo chegar à pasta temporária.
            $this->tela()->call('_startUpload', 'arquivo', [['name' => 'c.pdf', 'size' => 1000, 'type' => 'application/pdf']], false)
                ->assertForbidden();
            Usuario::where('login_cesmac', self::MATRICULA)->delete();
        }

        $this->assertNull($this->projeto->fresh()->certificado_anexo_id);
    }

    public function test_recusa_tipo_e_tamanho_fora_do_limite(): void
    {
        $this->projeto->moverRegistroPara('registrado');
        $mensagens = Anexo::mensagens('arquivo');

        $this->tela()->set('arquivo', UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'))
            ->assertHasErrors(['arquivo' => $mensagens['arquivo.*']])->assertSet('arquivo', null);
        // Acima do limite: o Livewire já recusa no envio temporário (config/livewire.php, o mesmo limite).
        $this->tela()->set('arquivo', $this->pdf('grande.pdf', Anexo::MAXIMO_KB + 1))->assertHasErrors('arquivo');

        $this->assertNull($this->projeto->fresh()->certificado_anexo_id);
        $this->assertSame(0, $this->projeto->anexos()->count());
    }

    public function test_antes_de_registrado_e_sem_certificado_o_envio_e_ignorado(): void
    {
        $this->projeto->moverRegistroPara('analise_inpi');

        $this->tela()->set('arquivo', $this->pdf())->assertNotDispatched('certificado-registro-enviado')->assertSet('arquivo', null);

        $this->assertNull($this->projeto->fresh()->certificado_anexo_id);
        $this->assertSame(0, $this->projeto->anexos()->count());
    }

    // --- Atualiza quando a fase muda na área de Registro ---

    public function test_mudar_a_fase_no_registro_avisa_a_janela(): void
    {
        Livewire::test(RegistroProjetos::class)->call('moverRegistro', $this->projeto->id, 'analise_inpi')
            ->assertDispatched('registro-alterado');
    }

    public function test_fase_ignorada_no_registro_nao_avisa(): void
    {
        Livewire::test(RegistroProjetos::class)->call('moverRegistro', $this->projeto->id, 'inexistente')
            ->assertNotDispatched('registro-alterado');
    }

    public function test_janela_redesenha_com_a_fase_nova(): void
    {
        $tela = $this->tela();
        $this->assertSeletor($tela->html(), '[aria-current=step]', 1, '/Envio da documentação/');
        $this->projeto->moverRegistroPara('analise_inpi');

        $this->assertSeletor($tela->dispatch('registro-alterado')->html(), '[aria-current=step]', 1, '/Análise do INPI/');
    }

    public function test_concluir_a_ultima_etapa_na_janela_comeca_a_linha_do_registro(): void
    {
        $this->projeto = Projeto::where('status', 'em_andamento')->firstOrFail();
        $tela = $this->tela()->assertSee('Aguardando');
        $this->projeto->etapas()->get()->last()->mudarPara('concluida');
        $this->assertSame('concluido', $this->projeto->fresh()->status);

        $this->assertSeletor($tela->dispatch('etapas-alteradas')->html(), '[aria-current=step]', 1, '/Envio da documentação/');
    }

    public function test_envio_fora_de_registrado_explica_o_motivo(): void
    {
        $this->projeto->moverRegistroPara('analise_inpi');

        $this->tela()->set('arquivo', $this->pdf())->assertHasErrors(['arquivo' => 'O certificado só pode ser enviado na fase Registrado.']);
    }

    public function test_marcar_nao_finalizado_avisa_a_linha_do_registro(): void
    {
        Livewire::test(QuadroProjetos::class)->call('abrir', $this->projeto->id)->call('alternarNaoFinalizado')
            ->assertDispatched('registro-alterado');
        $this->assertSame('nao_finalizado', $this->projeto->fresh()->status);
    }

    public function test_remover_ou_trocar_o_certificado_nos_anexos_avisa_a_linha_do_registro(): void
    {
        $certificado = $this->projeto->guardarCertificado($this->pdf('v1.pdf'));
        $comum = $this->projeto->anexarArquivo($this->pdf('comum.pdf'));

        Livewire::test(AnexosProjeto::class, ['projeto' => $this->projeto])->call('substituir', $certificado->id)
            ->set('substituto', $this->pdf('v2.pdf'))->assertDispatched('registro-alterado');
        Livewire::test(AnexosProjeto::class, ['projeto' => $this->projeto])->call('remover', $comum->id)
            ->assertNotDispatched('registro-alterado');
        Livewire::test(AnexosProjeto::class, ['projeto' => $this->projeto])->call('remover', $certificado->id)
            ->assertDispatched('registro-alterado');
    }

    // --- O que aparece ---

    private function bloco(string $html): string
    {
        return $this->assertSeletor($html, "#registro-no-projeto-{$this->projeto->id}", 1)->outerHtml();
    }

    public function test_projeto_em_andamento_mostra_a_linha_aguardando_sem_fases(): void
    {
        $this->projeto = Projeto::where('status', 'em_andamento')->firstOrFail();

        $html = $this->bloco($this->tela()->html());

        $this->assertSeletor($html, 'h4', 1, 'Registro de software');
        $this->assertStringContainsString('Começa quando o projeto for concluído.', $html);
        $this->assertStringContainsString('Aguardando', $html);
        $this->assertSeletor($html, 'ol li', 0);
        $this->assertStringNotContainsString('Envio da documentação', $html);
        $this->assertStringNotContainsString('Ver no Registro', $html);
        $this->assertStringNotContainsString('Certificado de registro', $html);
    }

    public function test_concluido_sem_fase_gravada_comeca_no_envio_da_documentacao(): void
    {
        $html = $this->bloco($this->tela()->html());

        $fases = $this->assertSeletor($html, 'ol li', 5);
        $this->assertSame(array_values(Projeto::ROTULOS_ETAPA_REGISTRO), $fases->each(fn ($li) => trim($li->text())));
        $this->assertSeletor($html, 'ol li[aria-current=step]', 1, 'Envio da documentação');
        $this->assertSeletor($html, 'ol li[data-estado=pendente]', 4);
    }

    public function test_fase_no_meio_marca_as_anteriores_como_concluidas_e_esconde_o_certificado(): void
    {
        $this->projeto->moverRegistroPara('analise_inpi');

        $html = $this->bloco($this->tela()->html());

        $this->assertSeletor($html, 'ol li[data-estado=concluida]', 3);
        $this->assertSeletor($html, 'ol li[aria-current=step][data-estado=atual]', 1, 'Análise do INPI');
        $this->assertSeletor($html, 'ol li[data-estado=pendente]', 1, 'Registrado');
        $this->assertStringNotContainsString('Certificado de registro', $html);
        $this->assertStringNotContainsString('Enviar certificado', $html);
    }

    public function test_registrado_sem_certificado_quem_muda_o_registro_ve_enviar(): void
    {
        $this->projeto->moverRegistroPara('registrado');

        $html = $this->bloco($this->tela()->html());

        $this->assertStringContainsString('✓ Registrado', $html);
        $this->assertSeletor($html, 'h5', 1, 'Certificado de registro');
        $this->assertSeletor($html, 'label', 1, '/Enviar certificado/');
        $this->assertSeletor($html, 'input[type=file][wire\\:model=arquivo]', 1);
        $this->assertStringContainsString('(PDF ou documento, até 20 MB)', $html);
        $this->assertStringNotContainsString('Certificado ainda não enviado.', $html);
    }

    public function test_registrado_sem_certificado_cliente_ve_que_falta(): void
    {
        $this->projeto->moverRegistroPara('registrado');
        $this->entrarLigadoAoProjeto('cliente');

        $html = $this->bloco($this->tela()->html());

        $this->assertStringContainsString('Certificado ainda não enviado.', $html);
        $this->assertStringNotContainsString('Enviar certificado', $html);
        $this->assertSeletor($html, 'input[type=file]', 0);
    }

    public function test_com_certificado_todos_baixam_e_so_quem_muda_o_registro_troca(): void
    {
        $this->projeto->moverRegistroPara('registrado');
        $certificado = $this->projeto->guardarCertificado($this->pdf('Certificado INPI.pdf'));

        $html = $this->bloco($this->tela()->html());
        $this->assertStringContainsString('Certificado INPI.pdf', $html);
        $baixar = $this->assertSeletor($html, 'a', 1, 'Baixar');
        $this->assertSame(route('anexos.show', $certificado), $baixar->attr('href'));
        $this->assertSeletor($html, 'label', 1, '/Trocar/');

        foreach (['cliente', 'desenvolvedor'] as $perfil) {
            $this->entrarLigadoAoProjeto($perfil);
            $html = $this->bloco($this->tela()->html());
            $this->assertSame(route('anexos.show', $certificado), $this->assertSeletor($html, 'a', 1, 'Baixar')->attr('href'));
            $this->assertStringNotContainsString('Trocar', $html);
            $this->assertSeletor($html, 'input[type=file]', 0);
            $this->get(route('anexos.show', $certificado))->assertOk();
            Usuario::where('login_cesmac', self::MATRICULA)->delete();
        }
    }

    public function test_fase_volta_de_registrado_e_o_certificado_continua(): void
    {
        $this->projeto->moverRegistroPara('registrado');
        $this->projeto->guardarCertificado($this->pdf('Certificado INPI.pdf'));
        $this->projeto->moverRegistroPara('analise_inpi');

        $html = $this->bloco($this->tela()->html());

        $this->assertSeletor($html, 'h5', 1, 'Certificado de registro');
        $this->assertSeletor($html, 'a', 1, 'Baixar');
    }

    public function test_ver_no_registro_so_com_ver_registro(): void
    {
        $html = $this->bloco($this->tela()->html());
        $link = $this->assertSeletor($html, 'a', 1, 'Ver no Registro →');
        $this->assertSame(route('quadros.registro', ['quadro' => $this->projeto->quadro_id, 'projeto' => $this->projeto->id]), $link->attr('href'));

        $this->entrarComo('lucas.pereira@cesmac.edu.br'); // Equipe de design: sem ver_registro
        $this->assertStringNotContainsString('Ver no Registro', $this->bloco($this->tela()->html()));
    }

    public function test_aparece_na_janela_do_quadro_e_na_do_registro_sem_mudar_o_contador(): void
    {
        foreach (["/?projeto={$this->projeto->id}", "/registro?projeto={$this->projeto->id}"] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSeletor($html, "#etapas-resumo-{$this->projeto->id} #registro-no-projeto-{$this->projeto->id}", 1);
            $this->assertSeletor($html, "#etapas-resumo-{$this->projeto->id} span", null, '5 de 5 concluídas');
        }
    }
}
