<?php

namespace Tests\Feature\Telas;

use App\Livewire\AnexosProjeto;
use App\Livewire\EtapasProjeto;
use App\Livewire\HashProjeto;
use App\Livewire\ObservacaoProjeto;
use App\Models\Projeto;
use App\Models\Usuario;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

// Auditoria de 16/12/2026: as partes da janela do projeto (anexos, observações, etapas, hash...) conferem a
// cada ação se a conta ainda enxerga o projeto, não só a permissão. Desenvolvedor que perde o vínculo (a
// matrícula sai do projeto) com a janela aberta recebe 403 e nada muda.
class AcessoNosFilhosDoProjetoTest extends TestCase
{
    private const MATRICULA = '2021104455';

    private Projeto $projeto;

    protected function setUp(): void
    {
        parent::setUp();
        $this->projeto = $this->projetoChamado('Biomedcells 2.0');
        $this->projeto->update(['logins_texto' => self::MATRICULA]);
        $this->actingAs(Usuario::criar(['nome' => 'Aluno', 'perfil' => 'desenvolvedor', 'login_cesmac' => self::MATRICULA]));
    }

    private function perderVinculo(): void
    {
        Projeto::whereKey($this->projeto->id)->first()->update(['logins_texto' => '']);
    }

    public function test_anexos_recusam_quem_perdeu_o_vinculo(): void
    {
        Storage::fake('local');
        $anexo = $this->projeto->anexarLink('https://exemplo.com/doc', 'Documento');
        $tela = fn () => Livewire::test(AnexosProjeto::class, ['projeto' => $this->projeto]); // uma janela aberta por ação
        $this->perderVinculo();

        $tela()->call('remover', $anexo->id)->assertForbidden();
        $tela()->call('abrirLink')->assertForbidden();
        $tela()->set('url', 'https://exemplo.com/outro')->assertForbidden();
        $tela()->call('salvarLink')->assertForbidden();
        $tela()->call('_startUpload', 'arquivo', [['name' => 'plano.pdf', 'size' => 10240, 'type' => 'application/pdf']], false)->assertForbidden();

        $this->assertSame([$anexo->id], $this->projeto->anexos()->pluck('id')->all());
    }

    public function test_observacoes_recusam_quem_perdeu_o_vinculo(): void
    {
        $aluno = auth()->user();
        $recado = $this->projeto->adicionarRecado('Meu recado.', $aluno);
        $tela = fn () => Livewire::test(ObservacaoProjeto::class, ['projeto' => $this->projeto]);
        $this->perderVinculo();

        $tela()->call('salvar')->assertForbidden();
        $tela()->call('remover', $recado->id)->assertForbidden();

        $this->assertSame([$recado->id], $this->projeto->recados()->pluck('id')->all());
    }

    public function test_etapas_e_hash_recusam_quem_perdeu_o_vinculo(): void
    {
        $etapa = $this->projeto->etapas()->first();
        $etapas = Livewire::test(EtapasProjeto::class, ['projeto' => $this->projeto]);
        $hash = Livewire::test(HashProjeto::class, ['projeto' => $this->projeto]);
        $this->perderVinculo();

        $etapas->call('mudarEstado', $etapa->id, 'concluida')->assertForbidden();
        $hash->call('salvar')->assertForbidden();

        $this->assertSame($etapa->estado, $etapa->fresh()->estado);
    }

    public function test_quem_continua_ligado_segue_usando(): void
    {
        Livewire::test(ObservacaoProjeto::class, ['projeto' => $this->projeto])
            ->set('texto', 'Tudo certo')->call('salvar')->assertOk()->assertHasNoErrors();

        $this->assertSame('Tudo certo', $this->projeto->recados()->first()->texto);
    }
}
