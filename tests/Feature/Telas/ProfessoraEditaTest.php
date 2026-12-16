<?php

namespace Tests\Feature\Telas;

use App\Livewire\BuscaProjetos;
use App\Livewire\FormularioProjeto;
use App\Livewire\HashProjeto;
use App\Livewire\ImportarProjetos;
use App\Livewire\QuadroProjetos;
use App\Livewire\TransferirProjeto;
use App\Models\Projeto;
use App\Models\Usuario;
use App\Support\PreviaAcessos;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

// A Professora de TCC alimenta o sistema (16/12/2026): cria, edita e exclui projetos, mas não transfere nem
// mexe em semestres. Hash e matrículas (Acesso CESMAC) passam a ser só da CITEC, separados do editar_projetos.
class ProfessoraEditaTest extends TestCase
{
    private const MATRICULAS = '2021104455, paula.reis';

    private function entrarComoProfessora(): Usuario
    {
        return $this->entrarComo('ana.souza@cesmac.edu.br');
    }

    private function projeto(): Projeto
    {
        return $this->projetoChamado('Biomedcells 2.0'); // 2026.2, o semestre vigente nos testes
    }

    private function concluido(): Projeto
    {
        return $this->projetoChamado('Identifica foto'); // 2026.2, concluído nos dados de exemplo
    }

    private function csv(array $linhas): UploadedFile
    {
        $texto = implode("\n", array_map(fn ($linha) => implode(';', $linha), $linhas))."\n";

        return UploadedFile::fake()->createWithContent('planilha.csv', $texto);
    }

    private function linhasCsv(string $conteudo): array
    {
        return array_map(fn ($linha) => str_getcsv($linha, ';', '"', ''), preg_split('/\r?\n/', trim(substr($conteudo, 3))));
    }

    // --- Perfil ---

    public function test_perfil_professora_edita_e_exclui_mas_nao_transfere_nem_mexe_em_semestres(): void
    {
        $professora = collect(PreviaAcessos::perfis())->firstWhere('id', 'professora')['permissoes'];

        $this->assertContains('editar_projetos', $professora);
        $this->assertContains('excluir_projetos', $professora);
        $this->assertNotContains('transferir_projetos', $professora);
        $this->assertNotContains('semestres', $professora);
    }

    // O perfil é lido do código (só o id fica na conta): as contas que já existem ganham as permissões novas.
    public function test_conta_de_professora_que_ja_existe_ganha_as_permissoes_novas(): void
    {
        $ana = Usuario::porEmail('ana.souza@cesmac.edu.br');

        $this->assertTrue($ana->pode('editar_projetos'));
        $this->assertTrue($ana->pode('excluir_projetos'));
        $this->assertFalse($ana->pode('transferir_projetos'));
        $this->assertFalse($ana->pode('semestres'));
    }

    // --- Gates só da CITEC ---

    public function test_hash_e_matriculas_sao_so_da_citec(): void
    {
        $citec = Usuario::porEmail('citec@cesmac.edu.br');
        $professora = Usuario::porEmail('ana.souza@cesmac.edu.br');
        $tudo = new Usuario(['perfil' => PreviaAcessos::PERSONALIZADO, 'permissoes' => [...array_keys(PreviaAcessos::PERMISSOES), 'hash', 'matriculas']]);

        foreach (['hash', 'matriculas'] as $gate) {
            $this->assertTrue(Gate::forUser($citec)->allows($gate), $gate);
            $this->assertFalse(Gate::forUser($professora)->allows($gate), $gate);
            $this->assertFalse(Gate::forUser($tudo)->allows($gate), "{$gate}: Personalizado com todas as chaves");
        }
    }

    // --- Criar, editar, excluir ---

    public function test_professora_cria_projeto(): void
    {
        $this->entrarComoProfessora();

        Livewire::test(QuadroProjetos::class)->call('novo')->assertSet('painel', 'novo');
        Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->set('nome', 'App da professora')->call('salvar')->assertHasNoErrors();

        $this->assertNotNull($this->quadroDoSemestre('2026.2')->projetos()->where('nome', 'App da professora')->first());
    }

    public function test_professora_edita_projeto_e_as_matriculas_gravadas_ficam(): void
    {
        $projeto = $this->projeto();
        $projeto->update(['logins_texto' => self::MATRICULAS]);
        $this->entrarComoProfessora();

        Livewire::withQueryParams(['projeto' => $projeto->id])->test(QuadroProjetos::class)->call('editar')->assertSet('painel', 'editar');
        Livewire::test(FormularioProjeto::class, ['quadro' => $projeto->quadro, 'projeto' => $projeto])
            ->set('orientador', 'Prof. Nova')->call('salvar')->assertHasNoErrors();

        $projeto->refresh();
        $this->assertSame('Prof. Nova', $projeto->orientador);
        $this->assertSame(self::MATRICULAS, $projeto->logins_texto);
        $this->assertSame(['2021104455', 'paula.reis'], $projeto->logins_cesmac);
    }

    public function test_professora_nao_grava_matriculas_com_acao_forjada(): void
    {
        $projeto = $this->projeto();
        $projeto->update(['logins_texto' => self::MATRICULAS]);
        $this->entrarComoProfessora();

        Livewire::test(FormularioProjeto::class, ['quadro' => $projeto->quadro, 'projeto' => $projeto])
            ->set('logins_texto', '2099999999')->call('salvar')->assertHasNoErrors();
        Livewire::test(FormularioProjeto::class, ['quadro' => $projeto->quadro])
            ->set('nome', 'Forjado')->set('logins_texto', '2099999999')->call('salvar')->assertHasNoErrors();

        $this->assertSame(self::MATRICULAS, $projeto->fresh()->logins_texto);
        $this->assertSame([], Projeto::where('nome', 'Forjado')->firstOrFail()->logins_cesmac);
    }

    public function test_professora_exclui_projeto(): void
    {
        $projeto = $this->projeto();
        $this->entrarComoProfessora();

        Livewire::withQueryParams(['projeto' => $projeto->id])->test(QuadroProjetos::class)->call('excluir')->assertOk();

        $this->assertNull(Projeto::find($projeto->id));
    }

    public function test_professora_nao_transfere_nem_cria_ou_exclui_semestre(): void
    {
        $this->entrarComoProfessora();

        Livewire::test(TransferirProjeto::class, ['projeto' => $this->projeto()])->assertForbidden();
        $this->post('/quadros', ['semestre' => '2027.1'])->assertForbidden();
        Livewire::test(QuadroProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.1')])->call('excluirSemestre')->assertForbidden();
    }

    // --- Matrículas: só CITEC ---

    public function test_formulario_da_professora_nao_traz_as_matriculas_no_estado_nem_no_html(): void
    {
        $projeto = $this->projeto();
        $projeto->update(['logins_texto' => self::MATRICULAS]);
        $this->entrarComoProfessora();

        $tela = Livewire::test(FormularioProjeto::class, ['quadro' => $projeto->quadro, 'projeto' => $projeto]);

        $this->assertNotSame(self::MATRICULAS, $tela->get('logins_texto'));
        $this->assertStringNotContainsString('2021104455', $tela->html());
        $this->assertSeletor($tela->html(), '#logins_texto', 0);
    }

    public function test_formulario_da_citec_traz_as_matriculas(): void
    {
        $projeto = $this->projeto();
        $projeto->update(['logins_texto' => self::MATRICULAS]);

        $tela = Livewire::test(FormularioProjeto::class, ['quadro' => $projeto->quadro, 'projeto' => $projeto])
            ->assertSet('logins_texto', self::MATRICULAS);

        $this->assertSeletor($tela->html(), 'input#logins_texto', 1);
    }

    public function test_painel_da_professora_nao_mostra_as_matriculas(): void
    {
        $projeto = $this->projeto();
        $projeto->update(['logins_texto' => self::MATRICULAS]);
        $this->entrarComoProfessora();

        $html = $this->get("/?projeto={$projeto->id}")->assertOk()->getContent();

        $this->assertSeletor($html, '#acesso-cesmac', 0);
        $this->assertStringNotContainsString('2021104455', $html);
    }

    public function test_painel_da_citec_mostra_as_matriculas(): void
    {
        $projeto = $this->projeto();
        $projeto->update(['logins_texto' => self::MATRICULAS]);

        $this->assertSeletor($this->get("/?projeto={$projeto->id}")->getContent(), '#acesso-cesmac', 1, '/2021104455/');
    }

    public function test_professora_importa_sem_a_coluna_matriculas(): void
    {
        $this->entrarComoProfessora();
        $quadro = $this->quadroDoSemestre('2026.2');

        $tela = Livewire::test(ImportarProjetos::class, ['quadro' => $quadro])
            ->set('arquivo', $this->csv([['Projeto', 'Matrículas'], ['App da professora', '2021104455']]))
            ->assertCount('novos', 1)
            ->assertSet('colunasIgnoradas', ['Matrículas'])
            ->call('importar');

        $this->assertSame([], $quadro->projetos()->where('nome', 'App da professora')->firstOrFail()->logins_cesmac);
        $this->assertStringNotContainsString('2021104455', $tela->html());
    }

    public function test_guia_de_importacao_da_professora_nao_tem_a_coluna_matriculas(): void
    {
        $this->entrarComoProfessora();

        $html = Livewire::test(ImportarProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.2')])->html();

        $this->assertSeletor($html, '#guia-colunas tbody th > span.font-semibold', 0, 'Matrículas');
    }

    public function test_guia_de_importacao_da_citec_tem_a_coluna_matriculas(): void
    {
        $html = Livewire::test(ImportarProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.2')])->html();

        $this->assertSeletor($html, '#guia-colunas tbody th > span.font-semibold', 1, 'Matrículas');
    }

    public function test_citec_importa_a_coluna_matriculas(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');

        Livewire::test(ImportarProjetos::class, ['quadro' => $quadro])
            ->set('arquivo', $this->csv([['Projeto', 'Matrículas'], ['App da CITEC', '2021104455']]))
            ->call('importar');

        $this->assertSame('2021104455', $quadro->projetos()->where('nome', 'App da CITEC')->firstOrFail()->logins_texto);
    }

    public function test_exportacao_e_modelo_da_professora_nao_tem_matriculas_nem_hash(): void
    {
        $this->projeto()->update(['logins_texto' => self::MATRICULAS]);
        $this->concluido()->update(['hash' => 'a3f5c9e1d2b4']);
        $this->entrarComoProfessora();
        $quadro = $this->quadroDoSemestre('2026.2');

        $conteudo = $this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv']))->assertOk()->streamedContent();
        $linhas = $this->linhasCsv($conteudo);
        $this->assertNotContains('Matrículas', $linhas[1]);
        $this->assertNotContains('Hash', $linhas[1]);
        $this->assertStringNotContainsString('2021104455', $conteudo);
        $this->assertStringNotContainsString('a3f5c9e1d2b4', $conteudo);

        $modelo = $this->linhasCsv($this->get(route('importacao.modelo', ['formato' => 'csv']))->streamedContent());
        $this->assertNotContains('Matrículas', $modelo[0]);
    }

    public function test_exportacao_da_citec_tem_matriculas_e_hash(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');

        $linhas = $this->linhasCsv($this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv']))->streamedContent());

        $this->assertContains('Matrículas', $linhas[1]);
        $this->assertContains('Hash', $linhas[1]);
    }

    // --- Hash: só CITEC ---

    public function test_professora_nao_ve_nem_grava_o_hash(): void
    {
        $projeto = $this->concluido();
        $projeto->update(['hash' => 'segredo']);
        $this->entrarComoProfessora();

        $tela = Livewire::test(HashProjeto::class, ['projeto' => $projeto]);
        $this->assertSeletor($tela->html(), '[data-hash-projeto]', 0);
        $this->assertStringNotContainsString('segredo', $tela->html());

        Livewire::test(HashProjeto::class, ['projeto' => $projeto])->call('editar')->assertForbidden();
        Livewire::test(HashProjeto::class, ['projeto' => $projeto])->set('hash', 'forjado')->call('salvar')->assertForbidden();
        $this->assertSame('segredo', $projeto->fresh()->hash);
    }

    public function test_professora_nao_tem_o_filtro_sem_hash(): void
    {
        $this->entrarComoProfessora();
        $quadro = $this->quadroDoSemestre('2026.2');

        $this->assertNull($quadro->concluidosSemHash(auth()->user()));
        $this->assertNull(Projeto::filtroDeStatusPara(Projeto::FILTRO_SEM_HASH, auth()->user()));
        Livewire::test(QuadroProjetos::class)->assertViewHas('concluidosSemHash', null);

        $busca = Livewire::test(BuscaProjetos::class, ['quadro' => $quadro])->set('escopo', 'semestre');
        $this->assertSeletor($busca->html(), 'input[name=busca_status][value='.Projeto::FILTRO_SEM_HASH.']', 0);
    }

    public function test_citec_tem_o_filtro_sem_hash(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');

        $this->assertNotNull($quadro->concluidosSemHash(auth()->user()));
        $busca = Livewire::test(BuscaProjetos::class, ['quadro' => $quadro])->set('escopo', 'semestre');
        $this->assertSeletor($busca->html(), 'input[name=busca_status][value='.Projeto::FILTRO_SEM_HASH.']', 1);
    }
}
