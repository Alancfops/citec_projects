<?php

namespace Tests\Feature\Telas;

use App\Livewire\AnexosProjeto;
use App\Livewire\FormularioRegistro;
use App\Models\Anexo;
use App\Models\Projeto;
use App\Models\RegistroSoftware;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MontaFormularioDocx;
use Tests\TestCase;

// Seção "Registro de software" na janela de um projeto concluído: enviar o formulário do NIT, conferir
// a prévia e confirmar.
class FormularioRegistroTest extends TestCase
{
    use MontaFormularioDocx;

    private Projeto $projeto;

    private const AUTORES = [
        ['Bia Rocha Lima', '000.000.000-00', 'Estudante', 'bia@exemplo.com', ''],
        ['Prof. Reis', '', 'Professor', '', ''],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->projeto = $this->projetoChamado('Identifica foto'); // concluído, dev "Bia Rocha"
    }

    private function tela()
    {
        return Livewire::test(FormularioRegistro::class, ['projeto' => $this->projeto]);
    }

    public function test_secao_so_aparece_em_projeto_concluido(): void
    {
        $this->assertSeletor($this->get("/?projeto={$this->projeto->id}")->getContent(), '#registro-software', 1, '/Enviar formulário/');

        $emAndamento = $this->projeto->quadro->projetos()->where('status', '!=', 'concluido')->first();
        $this->assertSeletor($this->get("/?projeto={$emAndamento->id}")->getContent(), '#registro-software', 0);
    }

    public function test_previa_nao_grava_e_confirmar_grava(): void
    {
        $tela = $this->tela()->set('arquivo', $this->formularioPreenchido(self::AUTORES))->assertSet('etapa', 'previa');

        $this->assertSame(0, RegistroSoftware::count());
        $previa = $this->assertSeletor($tela->html(), '#previa-registro', 1);
        $this->assertMatchesRegularExpression('/Bia Rocha\s*→\s*passa a ser\s*Bia Rocha Lima/u', $previa->text());
        $this->assertSeletor($tela->html(), '#previa-registro li', null, '/Prof\. Reis.*autor/su');

        $tela->call('confirmar')->assertSet('etapa', 'ver')->assertDispatched('formulario-registro-enviado');

        $this->assertSame(1, RegistroSoftware::count());
        $this->assertSame(['Bia Rocha Lima'], $this->projeto->fresh()->devs_responsaveis);
        $secao = $this->assertSeletor($tela->html(), '#registro-software', 1);
        $this->assertMatchesRegularExpression('/Identifica Foto.*03\/02\/2026.*PHP, JavaScript/su', $secao->text());
        $this->assertMatchesRegularExpression('/Enviar outro formulário/', $secao->text());
    }

    public function test_extensao_errada(): void
    {
        $this->tela()->set('arquivo', UploadedFile::fake()->create('f.pdf', 10, 'application/pdf'))
            ->assertHasErrors(['arquivo'])
            ->assertSee('Envie o formulário em Word (.docx).')
            ->assertSet('etapa', 'ver');
    }

    public function test_erro_geral_nao_deixa_confirmar(): void
    {
        $tela = $this->tela()->set('arquivo', $this->formularioDocx(['Ata da reunião']));

        $this->assertSeletor($tela->html(), '#previa-registro [role=alert]', 1, 'Esse arquivo não parece o formulário de registro do NIT.');
        $this->assertSeletor($tela->html(), '#previa-registro button', 0, '/Confirmar/');
        $tela->call('confirmar');
        $this->assertSame(0, RegistroSoftware::count());
    }

    public function test_formulario_em_branco_pode_ser_confirmado(): void
    {
        $tela = $this->tela()->set('arquivo', $this->formularioDocx(['Nome do Software:', 'Resumo do que o software faz:', 'Autores:']));

        $this->assertSeletor($tela->html(), '#previa-registro', 1, '/não preenchido/');
        $tela->call('confirmar');
        $this->assertSame([], $this->projeto->fresh()->registroSoftware->autores);
    }

    public function test_aviso_de_substituicao_e_etiqueta_no_anexo(): void
    {
        $this->tela()->set('arquivo', $this->formularioPreenchido([], 'form1.docx'))->call('confirmar');
        $this->projeto->anexarArquivo(UploadedFile::fake()->create('outro.pdf', 10, 'application/pdf'));

        $tela = $this->tela()->set('arquivo', $this->formularioPreenchido([], 'form2.docx'));
        $this->assertSeletor($tela->html(), '#previa-registro', 1, '/Vai substituir o formulário atual \(form1\.docx, enviado em 15\/10\/2026\)\./');

        $anexos = Livewire::test(AnexosProjeto::class, ['projeto' => $this->projeto])->html();
        $this->assertSeletor($anexos, '[data-formulario-registro]', 1);
        $formulario = $this->projeto->registroSoftware()->first()->anexo_id;
        $this->assertSeletor($anexos, "#anexo-{$formulario}", 1, '/Formulário de registro/');
    }

    public function test_projeto_desconcluido_antes_de_confirmar_nao_grava(): void
    {
        $tela = $this->tela()->set('arquivo', $this->formularioPreenchido(self::AUTORES));
        $this->projeto->forceFill(['status' => 'em_andamento'])->saveQuietly();

        $tela->call('confirmar')->assertSet('etapa', 'ver');
        $this->assertSame(0, RegistroSoftware::count());
    }

    public function test_cancelar_volta_sem_gravar(): void
    {
        $this->tela()->set('arquivo', $this->formularioPreenchido(self::AUTORES))->call('cancelar')->assertSet('etapa', 'ver');
        $this->assertSame(0, RegistroSoftware::count());
        $this->assertSame([], $this->projeto->anexos()->get()->all());
    }

    // --- Dados sensíveis (16/11/2026): o .docx tem CPF, endereço e telefone dos autores ---

    private function formularioGuardado(): Anexo
    {
        $this->tela()->set('arquivo', $this->formularioPreenchido(self::AUTORES))->call('confirmar');

        return $this->projeto->registroSoftware()->firstOrFail()->anexo;
    }

    public function test_formulario_guardado_so_abre_para_quem_muda_o_registro(): void
    {
        $anexo = $this->formularioGuardado();
        $this->get(route('anexos.show', $anexo))->assertOk(); // CITEC

        $this->entrarComo('marina.costa@cesmac.edu.br'); // Equipe de registro
        $this->get(route('anexos.show', $anexo))->assertOk();

        $this->entrarComo('ana.souza@cesmac.edu.br'); // Professora de TCC: vê o quadro, não muda o registro
        $this->get(route('anexos.show', $anexo))->assertForbidden();
    }

    public function test_formulario_some_dos_anexos_de_quem_nao_muda_o_registro(): void
    {
        $anexo = $this->formularioGuardado();
        $outro = $this->projeto->anexarArquivo(UploadedFile::fake()->create('ata.pdf', 10, 'application/pdf'));

        $this->entrarComo('ana.souza@cesmac.edu.br');
        Livewire::test(AnexosProjeto::class, ['projeto' => $this->projeto])
            ->assertDontSeeHtml(route('anexos.show', $anexo))->assertSeeHtml(route('anexos.show', $outro))
            ->assertDontSee('Formulário de registro')
            // Nem pelas ações: o anexo "não existe" para ela.
            ->call('remover', $anexo->id)->call('apelidar', $anexo->id)->assertSet('apelidando', null);
        $this->assertNotNull($anexo->fresh());

        // Os dados lidos (sem CPF, e-mail e telefone) continuam à vista na janela.
        Livewire::test(FormularioRegistro::class, ['projeto' => $this->projeto])->assertSee('Bia Rocha Lima')->assertDontSee('000.000.000-00');
    }

    public function test_equipe_de_registro_ve_o_formulario_nos_anexos(): void
    {
        $anexo = $this->formularioGuardado();

        $this->entrarComo('marina.costa@cesmac.edu.br');
        Livewire::test(AnexosProjeto::class, ['projeto' => $this->projeto])
            ->assertSeeHtml(route('anexos.show', $anexo))->assertSee('Formulário de registro');
    }
}
