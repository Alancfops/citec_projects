<?php

namespace Tests\Feature;

use App\Models\FotoHub;
use App\Models\Projeto;
use App\Models\Usuario;
use App\Support\PreviaAcessos;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// API pública (só leitura) do Hub de Aplicativos: o site do Hub lista o software registrado com logo e fotos.
class ApiAplicativosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(FotoHub::DISCO);
        $this->sairDaConta(); // o site do Hub não tem login
    }

    private function imagem(string $nome = 'tela.png'): UploadedFile
    {
        return UploadedFile::fake()->image($nome, 360, 720);
    }

    // Projeto concluído com o registro terminado, a logo e $fotos prints: aparece no Hub.
    private function publicar(string $nome, array $registro = [], int $fotos = 1): Projeto
    {
        $projeto = $this->projetoChamado($nome);
        $projeto->moverRegistroPara('registrado');
        if ($registro !== []) {
            $projeto->registroSoftware()->create($registro);
        }
        $projeto->trocarLogoHub($this->imagem('logo.png'));
        for ($i = 0; $i < $fotos; $i++) {
            $projeto->enviarFotoHub($this->imagem());
        }

        return $projeto;
    }

    private function nomes(string $url): array
    {
        return array_column($this->getJson($url)->assertOk()->json('data'), 'nome');
    }

    public function test_lista_so_o_software_registrado_com_logo_e_foto(): void
    {
        $this->publicar('Identifica foto');
        $semGaleria = $this->projetoChamado('AgilPlack');
        $semGaleria->moverRegistroPara('registrado');
        $semGaleria->trocarLogoHub($this->imagem());
        $semRegistro = $this->projetoChamado('Nosso Lar');
        $semRegistro->trocarLogoHub($this->imagem());
        $semRegistro->enviarFotoHub($this->imagem());

        $this->assertSame(['Identifica foto'], $this->nomes('/api/aplicativos'));
    }

    public function test_formato_do_aplicativo(): void
    {
        $projeto = $this->publicar('Identifica foto', [
            'nome_software' => 'Identifica', 'resumo' => 'Reconhece rostos em fotos.', 'data_publicacao' => '2025-03-10',
        ], fotos: 2);
        $projeto->forceFill(['aluno_solicitante' => 'Carla Dias', 'devs_responsaveis' => ['Bia Rocha', 'Caio Melo']])->save();
        [$logo, $foto1, $foto2] = $projeto->fotosHub()->get()->all();

        $resposta = $this->getJson('/api/aplicativos')->assertOk();

        $this->assertSame([
            'id' => $projeto->id,
            'nome' => 'Identifica',
            'formacao' => 'Uso interno',
            'curso' => 'Marketing',
            'professor' => 'Marketing',
            'aluno' => 'Carla Dias',
            'desenvolvedores' => ['Bia Rocha', 'Caio Melo'],
            'ano_publicacao' => 2025,
            'sobre' => 'Reconhece rostos em fotos.',
            'logo' => route('api.aplicativos.foto', $logo),
            'galeria' => [route('api.aplicativos.foto', $foto1), route('api.aplicativos.foto', $foto2)],
        ], $resposta->json('data.0'));
        $this->assertTrue($logo->logo);
    }

    public function test_sem_formulario_de_registro_usa_o_nome_do_projeto_e_o_ano_do_semestre(): void
    {
        $this->publicar('Identifica foto'); // 2026.2
        $this->publicar('AgilPlack', ['nome_software' => '  ', 'resumo' => null]); // 2026.1, nome em branco

        $dados = collect($this->getJson('/api/aplicativos')->json('data'))->keyBy('nome');

        $this->assertSame([2026, null], [$dados['Identifica foto']['ano_publicacao'], $dados['Identifica foto']['sobre']]);
        $this->assertSame(2026, $dados['AgilPlack']['ano_publicacao']);
        $this->assertSame('Mestrado', $dados['AgilPlack']['formacao']);
    }

    public function test_formacao_outro_mostra_o_que_foi_digitado(): void
    {
        $this->publicar('Nosso Lar');
        $this->assertSame('Projeto de extensão', $this->getJson('/api/aplicativos')->json('data.0.formacao'));

        DB::table('projetos')->where('nome', 'Nosso Lar')->update(['finalidade_outro' => null]);
        $this->assertSame('Outro', $this->getJson('/api/aplicativos')->json('data.0.formacao'));

        DB::table('projetos')->where('nome', 'Nosso Lar')->update(['finalidade' => null]);
        $this->assertNull($this->getJson('/api/aplicativos')->json('data.0.formacao'));
    }

    public function test_busca_por_texto_curso_e_formacao(): void
    {
        $this->publicar('Identifica foto', ['nome_software' => 'Rostos Já']);
        $this->publicar('AgilPlack');
        $this->publicar('Frontend acessível p/ mulheres: formação técnica com WCAG'); // Sistemas de Informação, TCC
        DB::table('projetos')->where('nome', 'AgilPlack')->update(['curso_setor_solicitante' => ' Sistemas de Informação ']);

        $this->assertSame(['Rostos Já'], $this->nomes('/api/aplicativos?q=identifica'));
        $this->assertSame(['Rostos Já'], $this->nomes('/api/aplicativos?q=bia rocha'));
        $this->assertSame(['Rostos Já'], $this->nomes('/api/aplicativos?q=rostos ja'), 'o nome mostrado no Hub também é buscado');
        $this->assertEqualsCanonicalizing(['AgilPlack', 'Frontend acessível p/ mulheres: formação técnica com WCAG'],
            $this->nomes('/api/aplicativos?curso='.urlencode('sistemas de informacao')));
        $this->assertSame(['AgilPlack'], $this->nomes('/api/aplicativos?formacao=mestrado'));
        $this->assertSame([], $this->nomes('/api/aplicativos?formacao=nao_existe'));
        $this->assertSame([], $this->nomes('/api/aplicativos?curso=Marketing&formacao=tcc'));

        DB::table('projetos')->where('nome', 'AgilPlack')->update(['finalidade' => 'doutorado']);
        $this->assertSame(['AgilPlack'], $this->nomes('/api/aplicativos?formacao=doutorado'));
    }

    public function test_ordem_recente_e_por_nome(): void
    {
        $this->publicar('Identifica foto', ['nome_software' => 'Zeta Foto', 'data_publicacao' => '2024-05-01']);
        $this->publicar('AgilPlack', ['data_publicacao' => '2025-01-01']);
        $this->publicar('Prof. I.A.'); // sem data: no fim
        $this->publicar('Nosso Lar'); // sem data, id maior que o do Prof. I.A.: antes dele

        $this->assertSame(['AgilPlack', 'Zeta Foto', 'Nosso Lar', 'Prof. I.A.'], $this->nomes('/api/aplicativos'));
        $this->assertSame(['AgilPlack', 'Zeta Foto', 'Nosso Lar', 'Prof. I.A.'], $this->nomes('/api/aplicativos?ordem=qualquer'));
        $this->assertSame(['AgilPlack', 'Nosso Lar', 'Prof. I.A.', 'Zeta Foto'], $this->nomes('/api/aplicativos?ordem=nome'));
    }

    public function test_paginacao_de_24(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        for ($i = 1; $i <= 25; $i++) {
            $projeto = new Projeto(['nome' => sprintf('App %02d', $i)]);
            $projeto->quadro_id = $quadro->id;
            $projeto->status = 'concluido';
            $projeto->save();
            $projeto->moverRegistroPara('registrado');
            $projeto->trocarLogoHub($this->imagem());
            $projeto->enviarFotoHub($this->imagem());
        }

        $primeira = $this->getJson('/api/aplicativos?ordem=nome')->assertOk();
        $this->assertCount(24, $primeira->json('data'));
        $this->assertSame([24, 25, 2], [$primeira->json('meta.per_page'), $primeira->json('meta.total'), $primeira->json('meta.last_page')]);
        $this->assertStringContainsString('ordem=nome', $primeira->json('links.next'));

        $this->assertSame(['App 25'], $this->nomes('/api/aplicativos?ordem=nome&page=2'));
    }

    public function test_lista_sem_n_mais_1(): void
    {
        $this->publicar('Identifica foto', ['nome_software' => 'Identifica']);
        DB::enableQueryLog();
        $this->getJson('/api/aplicativos')->assertOk();
        $comUm = count(DB::getQueryLog());

        $this->publicar('AgilPlack', ['nome_software' => 'Agil'], fotos: 3);
        $this->publicar('Nosso Lar', fotos: 2);
        DB::flushQueryLog();
        $this->assertCount(3, $this->getJson('/api/aplicativos')->assertOk()->json('data'));

        $this->assertSame($comUm, count(DB::getQueryLog()));
    }

    public function test_filtros_trazem_os_cursos_e_formacoes_do_hub(): void
    {
        $this->publicar('Identifica foto'); // Marketing, uso interno
        $this->publicar('Nosso Lar'); // Externo, outro
        $this->publicar('Frontend acessível p/ mulheres: formação técnica com WCAG'); // Sistemas de Informação, TCC
        DB::table('projetos')->where('nome', 'Nosso Lar')->update(['curso_setor_solicitante' => ' marketing ']);
        $fora = $this->projetoChamado('AgilPlack'); // MPPS, mestrado, sem fotos
        $fora->moverRegistroPara('registrado');
        $this->publicar('Prof. I.A.');
        DB::table('projetos')->where('nome', 'Prof. I.A.')->update(['finalidade' => 'doutorado', 'curso_setor_solicitante' => 'Marketing']);

        $this->getJson('/api/aplicativos/filtros')->assertOk()->assertExactJson([
            'cursos' => ['Marketing', 'Sistemas de Informação'],
            'formacoes' => [
                ['chave' => 'tcc', 'rotulo' => 'TCC'],
                ['chave' => 'doutorado', 'rotulo' => 'Doutorado'],
                ['chave' => 'uso_interno', 'rotulo' => 'Uso interno'],
                ['chave' => 'outro', 'rotulo' => 'Outro'],
            ],
        ]);
    }

    public function test_um_aplicativo_so_se_estiver_no_hub(): void
    {
        $projeto = $this->publicar('Identifica foto', ['nome_software' => 'Identifica']);

        $this->getJson("/api/aplicativos/{$projeto->id}")->assertOk()->assertJsonPath('data.nome', 'Identifica');

        $fora = $this->projetoChamado('AgilPlack');
        $this->getJson("/api/aplicativos/{$fora->id}")->assertNotFound()->assertJsonStructure(['message']);
        $this->getJson('/api/aplicativos/999999')->assertNotFound();
    }

    // O site do Hub fica em outro endereço e chama a API pelo navegador: precisa do CORS liberado.
    public function test_outro_site_pode_consultar_pelo_navegador(): void
    {
        $this->publicar('Identifica foto');

        $this->getJson('/api/aplicativos', ['Origin' => 'https://hub.exemplo.edu.br'])
            ->assertOk()->assertHeader('Access-Control-Allow-Origin', '*');
        $this->getJson('/api/aplicativos/filtros', ['Origin' => 'https://hub.exemplo.edu.br'])
            ->assertOk()->assertHeader('Access-Control-Allow-Origin', '*');
        $this->call('OPTIONS', '/api/aplicativos', [], [], [], [
            'HTTP_ORIGIN' => 'https://hub.exemplo.edu.br', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ])->assertNoContent()->assertHeader('Access-Control-Allow-Origin', '*');
    }

    public function test_paginacao_traz_links_e_totais_para_o_site(): void
    {
        $this->publicar('Identifica foto');

        $this->getJson('/api/aplicativos?q=identifica')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('meta.current_page', 1)->assertJsonPath('meta.last_page', 1)
            ->assertJsonPath('links.next', null)
            ->assertJsonPath('links.first', fn (string $url) => str_contains($url, 'q=identifica'));
    }

    public function test_entrada_malformada_nao_derruba_a_api(): void
    {
        foreach (['/api/aplicativos/abc', '/api/aplicativos/99999999999999999999', '/api/aplicativos/fotos/abc', '/api/aplicativos/fotos/99999999999999999999'] as $url) {
            $this->getJson($url)->assertNotFound();
        }
        foreach (['q', 'curso', 'formacao', 'ordem'] as $parametro) {
            $this->getJson("/api/aplicativos?{$parametro}[]=x")->assertUnprocessable()->assertJsonValidationErrors($parametro);
        }
        $this->getJson('/api/aplicativos?q='.str_repeat('a', 256))->assertUnprocessable();
    }

    public function test_foto_publica_so_com_o_projeto_no_hub(): void
    {
        $projeto = $this->publicar('Identifica foto');
        $foto = $projeto->galeriaHub()->first();

        $resposta = $this->get(route('api.aplicativos.foto', $foto))->assertOk();
        $this->assertSame('nosniff', $resposta->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('public', $resposta->headers->get('Cache-Control'));
        $this->assertSame('image/png', $resposta->headers->get('Content-Type'));

        $projeto->logoHub->delete(); // saiu do Hub
        $this->get(route('api.aplicativos.foto', $foto))->assertNotFound();
        $this->get('/api/aplicativos/fotos/999999')->assertNotFound();
    }

    public function test_foto_no_gerenciador_antes_de_estar_no_hub(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        $foto = $projeto->enviarFotoHub($this->imagem());

        $this->get(route('fotos-hub.show', $foto))->assertRedirect(route('login'));

        $this->entrarComo('citec@cesmac.edu.br');
        $resposta = $this->get(route('fotos-hub.show', $foto))->assertOk();
        $this->assertSame('nosniff', $resposta->headers->get('X-Content-Type-Options'));

        $visitante = new Usuario(['nome' => 'Visitante', 'email' => 'visitante@parceiro.com.br', 'perfil' => PreviaAcessos::PERSONALIZADO, 'permissoes' => ['ver_quadro', 'anexos']]);
        $visitante->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();
        $this->actingAs($visitante);
        $this->get(route('fotos-hub.show', $foto))->assertForbidden();
    }
}
