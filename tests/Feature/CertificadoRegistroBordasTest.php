<?php

namespace Tests\Feature;

use App\Livewire\AnexosProjeto;
use App\Livewire\ImportarProjetos;
use App\Livewire\QuadroProjetos;
use App\Livewire\TransferirProjeto;
use App\Models\Anexo;
use App\Models\Projeto;
use App\Models\Quadro;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

// Bordas do certificado de registro do INPI (24/11/2026): o certificado é um anexo apontado por
// projetos.certificado_anexo_id; aqui, o que acontece com ele no download, na exclusão, na transferência,
// na exportação/importação, na API do Hub e na migration.
class CertificadoRegistroBordasTest extends TestCase
{
    private const MATRICULA = '2021104455';

    private Projeto $projeto;

    private Anexo $certificado;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->projeto = $this->projetoChamado('Identifica foto'); // concluído, 2026.2 (vigente nos testes)
        $this->projeto->moverRegistroPara('registrado');
        $this->certificado = $this->projeto->guardarCertificado($this->pdf('Certificado INPI.pdf'));
    }

    private function pdf(string $nome = 'documento.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($nome, 30, 'application/pdf');
    }

    private function contaLigada(string $perfil, string $matricula = self::MATRICULA): Usuario
    {
        return Usuario::criar(['nome' => 'Ligado', 'perfil' => $perfil, 'login_cesmac' => $matricula]);
    }

    private function contaPersonalizada(array $permissoes): Usuario
    {
        $usuario = new Usuario(['nome' => 'Visitante', 'email' => 'v'.Usuario::count().'@parceiro.com.br', 'perfil' => 'personalizado', 'permissoes' => $permissoes]);
        $usuario->forceFill(['password' => 'citec12345', 'trocar_senha' => false])->save();

        return $usuario;
    }

    // --- 1. Download pela rota anexos.show ---

    public function test_desenvolvedor_e_cliente_do_projeto_baixam_o_certificado(): void
    {
        $this->projeto->update(['logins_texto' => self::MATRICULA]);

        foreach (['desenvolvedor', 'cliente'] as $perfil) {
            $this->actingAs($this->contaLigada($perfil));
            $resposta = $this->get(route('anexos.show', $this->certificado))->assertOk()->assertHeader('Content-Disposition');
            $this->assertStringContainsString('Certificado INPI.pdf', (string) $resposta->headers->get('Content-Disposition'));
            $this->assertSame('nosniff', $resposta->headers->get('X-Content-Type-Options'));
            Usuario::where('login_cesmac', self::MATRICULA)->delete();
        }
    }

    public function test_equipe_de_registro_baixa_o_certificado(): void
    {
        $this->entrarComo('marina.costa@cesmac.edu.br');

        $this->get(route('anexos.show', $this->certificado))->assertOk();
    }

    public function test_desenvolvedor_e_cliente_de_outro_projeto_nao_baixam(): void
    {
        $this->projetoChamado('Biomedcells 2.0')->update(['logins_texto' => self::MATRICULA]);

        foreach (['desenvolvedor', 'cliente'] as $perfil) {
            $this->actingAs($this->contaLigada($perfil));
            $this->get(route('anexos.show', $this->certificado))->assertForbidden();
            Usuario::where('login_cesmac', self::MATRICULA)->delete();
        }
    }

    public function test_conta_sem_ver_quadro_nem_ver_registro_nao_baixa(): void
    {
        $this->actingAs($this->contaPersonalizada(['observacoes']));

        $this->get(route('anexos.show', $this->certificado))->assertForbidden();
    }

    public function test_sem_login_nao_baixa(): void
    {
        $this->sairDaConta();

        $this->get(route('anexos.show', $this->certificado))->assertRedirect(route('login'));
    }

    // --- 2. Exclusões ---

    public function test_excluir_o_projeto_com_certificado_apaga_o_anexo_e_o_arquivo(): void
    {
        Livewire::withQueryParams(['projeto' => $this->projeto->id])->test(QuadroProjetos::class)
            ->call('excluir')->assertSet('aviso', 'Projeto “Identifica foto” excluído.');

        $this->assertNull(Projeto::find($this->projeto->id));
        $this->assertNull(Anexo::find($this->certificado->id));
        Storage::disk('local')->assertMissing($this->certificado->caminho);
    }

    // Sem os eventos do Eloquent (só as FKs do banco): anexos.projeto_id em cascata e
    // projetos.certificado_anexo_id com SET NULL não brigam ao apagar a mesma linha. Por esse caminho o
    // arquivo fica no disco (o mesmo vale para qualquer anexo): nenhum código do app apaga projetos em massa,
    // só os testes (apagarTudo).
    public function test_apagar_no_banco_em_massa_nao_esbarra_na_fk_circular(): void
    {
        Projeto::whereKey($this->projeto->id)->delete();

        $this->assertNull(Projeto::find($this->projeto->id));
        $this->assertSame(0, Anexo::where('projeto_id', $this->projeto->id)->count());
        Storage::disk('local')->assertExists($this->certificado->caminho);

        $this->apagarTudo(); // o mesmo caminho dos testes que esvaziam o banco
        $this->assertSame(0, Quadro::count());
    }

    public function test_semestre_com_projeto_com_certificado_sai_depois_que_o_projeto_sai(): void
    {
        $quadro = Quadro::create(['semestre' => '2027.1']);
        $projeto = $quadro->projetos()->create(['nome' => 'Com certificado']);
        $certificado = $projeto->guardarCertificado($this->pdf());

        Livewire::test(QuadroProjetos::class, ['quadro' => $quadro])->call('excluirSemestre')->assertNoRedirect()
            ->assertSet('aviso', 'O semestre 2027.1 não pode ser excluído porque tem 1 projeto. Exclua ou transfira o projeto antes.');
        $this->assertNotNull(Quadro::find($quadro->id));

        Livewire::withQueryParams(['projeto' => $projeto->id])->test(QuadroProjetos::class, ['quadro' => $quadro])->call('excluir')
            ->assertSet('aviso', 'Projeto “Com certificado” excluído.');
        Livewire::test(QuadroProjetos::class, ['quadro' => $quadro->fresh()])->call('excluirSemestre')->assertRedirect(route('raiz'));

        $this->assertNull(Quadro::find($quadro->id));
        $this->assertNull(Anexo::find($certificado->id));
        Storage::disk('local')->assertMissing($certificado->caminho);
    }

    // --- 3. Transferência ---

    public function test_transferir_o_projeto_mantem_o_certificado(): void
    {
        $destino = Quadro::create(['semestre' => '2027.1']);

        Livewire::test(TransferirProjeto::class, ['projeto' => $this->projeto])->call('abrir')
            ->set('destino', $destino->id)->call('transferir')->assertHasNoErrors();

        $movido = $this->projeto->fresh();
        $this->assertSame($destino->id, $movido->quadro_id);
        $this->assertTrue($movido->certificado->is($this->certificado));
        $this->assertSame($movido->id, $this->certificado->fresh()->projeto_id);
        Storage::disk('local')->assertExists($this->certificado->caminho);
        $this->get(route('anexos.show', $this->certificado))->assertOk();
    }

    // --- 4. Exportação e importação ---

    public function test_exportacao_funciona_e_nao_leva_o_certificado(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');

        foreach (['csv', 'xlsx', 'pdf'] as $formato) {
            $this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => $formato]))->assertOk();
            $this->get(route('quadros.registro.exportar', ['quadro' => $quadro, 'formato' => $formato]))->assertOk();
        }
        $csv = $this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv']))->streamedContent();
        $this->assertStringContainsString('Identifica foto', $csv);
        $this->assertStringNotContainsString('Certificado INPI', $csv);
        $csv = $this->get(route('quadros.registro.exportar', ['quadro' => $quadro, 'formato' => 'csv']))->streamedContent();
        $this->assertStringContainsString('Identifica foto', $csv);
        $this->assertStringNotContainsString('Certificado INPI', $csv);
    }

    // A importação que mexe num projeto existente (ganha um aluno) não toca no certificado dele.
    public function test_importar_aluno_no_projeto_com_certificado_mantem_o_certificado(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');

        Livewire::test(ImportarProjetos::class, ['quadro' => $quadro])
            ->set('arquivo', UploadedFile::fake()->createWithContent('projetos.csv', "Nome;Devs\nIdentifica foto;Aluno Novo\n"))
            ->assertHasNoErrors()->assertSet('novos', [])->assertCount('atualizados', 1)
            ->call('importar')->assertSet('etapa', 'concluida')->assertSet('alterados', 1);

        $atualizado = $this->projeto->fresh();
        $this->assertContains('Aluno Novo', $atualizado->devs_responsaveis);
        $this->assertSame($this->certificado->id, $atualizado->certificado_anexo_id);
    }

    public function test_coluna_de_certificado_na_planilha_e_ignorada(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $csv = "Nome;certificado_anexo_id;Certificado\nApp importado;{$this->certificado->id};{$this->certificado->id}\n";

        $tela = Livewire::test(ImportarProjetos::class, ['quadro' => $quadro])
            ->set('arquivo', UploadedFile::fake()->createWithContent('projetos.csv', $csv))
            ->assertHasNoErrors()->assertSet('colunasIgnoradas', ['certificado_anexo_id', 'Certificado']);
        $tela->call('importar')->assertSet('etapa', 'concluida');

        $importado = $quadro->projetos()->where('nome', 'App importado')->sole();
        $this->assertNull($importado->certificado_anexo_id);
        $this->assertSame($this->certificado->id, $this->projeto->fresh()->certificado_anexo_id);
        $this->assertSame(1, Projeto::where('certificado_anexo_id', $this->certificado->id)->count());
    }

    // --- 5. API pública do Hub ---

    public function test_api_do_hub_nao_expoe_o_certificado(): void
    {
        $this->projeto->trocarLogoHub(UploadedFile::fake()->image('logo.png', 360, 720));
        $this->projeto->enviarFotoHub(UploadedFile::fake()->image('tela.png', 360, 720));
        $this->sairDaConta();

        foreach (['/api/aplicativos', "/api/aplicativos/{$this->projeto->id}"] as $url) {
            $resposta = $this->getJson($url)->assertOk();
            $json = $resposta->getContent();
            $this->assertStringContainsString('Identifica foto', $json);
            $this->assertStringNotContainsString('Certificado INPI', $json);
            $this->assertStringNotContainsString($this->certificado->caminho, $json);
            $this->assertStringNotContainsString('/anexos/', $json);
        }
        $this->assertSame(['id', 'nome', 'formacao', 'curso', 'professor', 'aluno', 'desenvolvedores', 'ano_publicacao', 'sobre', 'logo', 'galeria'],
            array_keys($this->getJson("/api/aplicativos/{$this->projeto->id}")->json('data')));
    }

    // --- 6. Equipe de registro mexe no certificado pela lista de anexos ---

    public function test_equipe_de_registro_substitui_o_certificado_pela_lista_de_anexos(): void
    {
        $this->entrarComo('marina.costa@cesmac.edu.br');
        $caminhoAntigo = $this->certificado->caminho;

        Livewire::test(AnexosProjeto::class, ['projeto' => $this->projeto])
            ->call('substituir', $this->certificado->id)->assertSet('substituindo', $this->certificado->id)
            ->set('substituto', $this->pdf('Certificado novo.pdf'))->assertHasNoErrors()
            ->assertDispatched('registro-alterado')->assertSet('substituindo', null);

        $this->assertSame('Certificado novo.pdf', $this->certificado->fresh()->nome);
        $this->assertSame($this->certificado->id, $this->projeto->fresh()->certificado_anexo_id);
        Storage::disk('local')->assertMissing($caminhoAntigo);
    }

    public function test_equipe_de_registro_apelida_o_certificado_pela_lista_de_anexos(): void
    {
        $this->entrarComo('marina.costa@cesmac.edu.br');

        Livewire::test(AnexosProjeto::class, ['projeto' => $this->projeto])
            ->call('apelidar', $this->certificado->id)->assertSet('apelidando', $this->certificado->id)
            ->set('apelido', '  Certificado 2026  ')->call('salvarApelido')->assertHasNoErrors()
            ->assertSet('apelidando', null);

        $this->assertSame('Certificado 2026', $this->certificado->fresh()->apelido);
    }

    public function test_equipe_de_registro_remove_o_certificado_pela_lista_de_anexos(): void
    {
        $this->entrarComo('marina.costa@cesmac.edu.br');

        Livewire::test(AnexosProjeto::class, ['projeto' => $this->projeto])
            ->call('remover', $this->certificado->id)->assertOk()->assertDispatched('registro-alterado');

        $this->assertNull($this->certificado->fresh());
        Storage::disk('local')->assertMissing($this->certificado->caminho);
        $this->assertNull($this->projeto->fresh()->certificado_anexo_id);
    }

    // --- 7. Contador das etapas ---

    public function test_contador_das_etapas_nao_conta_o_registro_nem_o_certificado(): void
    {
        foreach (['envio_documentacao', 'analise_inpi', 'registrado'] as $fase) {
            $this->projeto->moverRegistroPara($fase);
            $html = $this->get("/?projeto={$this->projeto->id}")->assertOk()->getContent();
            $this->assertSeletor($html, "#etapas-resumo-{$this->projeto->id} span", null, '5 de 5 concluídas');
        }

        $emAndamento = Projeto::where('status', 'em_andamento')->firstOrFail();
        $concluidas = $emAndamento->etapas()->where('estado', 'concluida')->count();
        $html = $this->get("/?projeto={$emAndamento->id}")->assertOk()->getContent();
        $this->assertSeletor($html, "#etapas-resumo-{$emAndamento->id} span", null, "{$concluidas} de 5 concluídas");
    }

    // --- 8. Migration ---

    public function test_migration_desfaz_e_refaz(): void
    {
        $migracao = require database_path('migrations/2026_11_23_120000_adiciona_certificado_aos_projetos.php');

        $migracao->down();
        $this->assertFalse(Schema::hasColumn('projetos', 'certificado_anexo_id'));
        $this->assertNotNull(Anexo::find($this->certificado->id), 'desfazer não apaga o anexo');

        $migracao->up();
        $this->assertTrue(Schema::hasColumn('projetos', 'certificado_anexo_id'));
        $this->assertNull($this->projeto->fresh()->certificado_anexo_id);

        // A FK voltou com o SET NULL: apontar e apagar o anexo limpa a coluna.
        $novo = $this->projeto->fresh()->guardarCertificado($this->pdf());
        $novo->delete();
        $this->assertNull($this->projeto->fresh()->certificado_anexo_id);
    }
}
