<?php

namespace Tests\Feature;

use App\Livewire\ImportarProjetos;
use App\Models\Projeto;
use App\Models\Quadro;
use App\Planilhas\ColunasProjeto;
use App\Planilhas\ImportadorProjetos;
use App\Planilhas\ResultadoImportacao;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

// Importar uma planilha completa os projetos que já existem no semestre: só os campos vazios (professores: os que faltam), nunca
// sobrescreve; casa pelo nome do projeto ou pela coluna Nome App.
class ImportacaoCompletarTest extends TestCase
{
    private const INCLUSAO = 'Inclusão digital e o apoio à tomada de decisão p/ microempreendedores de Maceió (Plat. Web + I.A.)';

    private function quadro(): Quadro
    {
        return $this->quadroDoSemestre('2026.2');
    }

    private function analisar(array $linhas): ResultadoImportacao
    {
        return (new ImportadorProjetos)->analisar($this->quadro(), $linhas);
    }

    private function criar(string $nome, array $atributos = []): Projeto
    {
        return $this->quadro()->projetos()->create(['nome' => $nome, ...$atributos]);
    }

    private function camposDoProjeto(Projeto $projeto): array
    {
        return $projeto->fresh()->only(['nome', 'professor_cliente', 'aluno_solicitante', 'curso_setor_solicitante', 'orientador',
            'finalidade', 'finalidade_outro', 'devs_responsaveis', 'logins_cesmac', 'status']);
    }

    // --- Completar só os campos vazios ---

    public function test_projeto_existente_tem_os_campos_vazios_completados_os_professores_acrescentados_e_os_preenchidos_ficam_iguais(): void
    {
        $projeto = $this->criar('App Parcial', ['professores_texto' => 'Lima']);
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [
            ['Projeto', 'Professor(a)', 'Aluno solicitante', 'Curso', 'Orientador', 'Categoria'],
            ['app parcial', 'Outra professora', 'Bia', 'Medicina', 'Reis', 'Mestrado'],
        ]);

        $this->assertSame([], $resultado->novos);
        $this->assertSame([], $resultado->existentes);
        $this->assertSame([[
            'linhas' => [2], 'id' => $projeto->id, 'nome' => 'App Parcial', 'devs' => [], 'logins' => [],
            'campos' => ['professores_texto' => 'Outra professora', 'aluno_solicitante' => 'Bia', 'curso_setor_solicitante' => 'Medicina', 'orientador' => 'Reis', 'finalidade' => 'mestrado', 'finalidade_outro' => null],
            'preenchidos' => [
                ['rotulo' => 'Professor(a)', 'valor' => 'Outra professora'],
                ['rotulo' => 'Aluno solicitante', 'valor' => 'Bia'],
                ['rotulo' => 'Curso', 'valor' => 'Medicina'],
                ['rotulo' => 'Orientador', 'valor' => 'Reis'],
                ['rotulo' => 'Finalidade', 'valor' => 'Mestrado'],
            ],
        ]], $resultado->atualizados);

        $this->assertSame(['importados' => 0, 'atualizados' => 1], $importador->importar($this->quadro(), [], $resultado->atualizados));
        $depois = $projeto->fresh();
        $this->assertSame(['Lima, Outra professora', 'Bia', 'Medicina', 'Reis', 'mestrado', null],
            [$depois->professores_texto, $depois->aluno_solicitante, $depois->curso_setor_solicitante, $depois->orientador, $depois->finalidade, $depois->finalidade_outro]);
    }

    public function test_finalidade_outro_entra_junto_com_a_finalidade_e_a_previa_mostra_o_texto(): void
    {
        $projeto = $this->criar('App Outro');
        $resultado = $this->analisar([['Projeto', 'Categoria'], ['App Outro', 'CNPq']]);

        $this->assertSame(['finalidade' => 'outro', 'finalidade_outro' => 'CNPq'], $resultado->atualizados[0]['campos']);
        $this->assertSame([['rotulo' => 'Finalidade', 'valor' => 'CNPq']], $resultado->atualizados[0]['preenchidos']);

        (new ImportadorProjetos)->importar($this->quadro(), [], $resultado->atualizados);
        $this->assertSame(['outro', 'CNPq'], [$projeto->fresh()->finalidade, $projeto->fresh()->finalidade_outro]);
    }

    public function test_projeto_com_tudo_preenchido_fica_em_ja_existe_e_nada_muda(): void
    {
        $projeto = $this->projetoChamado(self::INCLUSAO);
        $antes = $this->camposDoProjeto($projeto);
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [
            ['Projeto', 'Professor(a)', 'Aluno solicitante', 'Curso', 'Orientador', 'Finalidade', 'Devs'],
            [self::INCLUSAO, 'TACY', 'Outro aluno', 'Direito', 'Outro orientador', 'Mestrado', 'João Lima'],
        ]);

        $this->assertSame([], $resultado->atualizados);
        $this->assertSame([['linha' => 2, 'nome' => self::INCLUSAO]], $resultado->existentes);
        $importador->importar($this->quadro(), $resultado->novos, $resultado->atualizados);
        $this->assertSame($antes, $this->camposDoProjeto($projeto));
    }

    public function test_campo_preenchido_entre_a_previa_e_a_confirmacao_nao_e_sobrescrito(): void
    {
        $projeto = $this->criar('App Corrida');
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [['Projeto', 'Curso', 'Orientador', 'Finalidade'], ['App Corrida', 'Medicina', 'Reis', 'Extensão']]);
        $projeto->update(['curso_setor_solicitante' => 'Direito', 'finalidade' => 'tcc']); // alguém preencheu antes

        $this->assertSame(['importados' => 0, 'atualizados' => 1], $importador->importar($this->quadro(), [], $resultado->atualizados));
        $depois = $projeto->fresh();
        $this->assertSame(['Direito', 'Reis', 'tcc', null], [$depois->curso_setor_solicitante, $depois->orientador, $depois->finalidade, $depois->finalidade_outro]);
    }

    public function test_tudo_preenchido_entre_a_previa_e_a_confirmacao_nao_conta_como_atualizado(): void
    {
        $projeto = $this->criar('App Corrida');
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [['Projeto', 'Curso'], ['App Corrida', 'Medicina']]);
        $projeto->update(['curso_setor_solicitante' => 'Direito']);

        $this->assertSame(['importados' => 0, 'atualizados' => 0], $importador->importar($this->quadro(), [], $resultado->atualizados));
        $this->assertSame('Direito', $projeto->fresh()->curso_setor_solicitante);
    }

    // A prévia é travada na tela, mas a gravação só aceita os campos completáveis.
    public function test_gravacao_ignora_campos_que_nao_sao_completaveis(): void
    {
        $projeto = $this->criar('App Seguro');
        (new ImportadorProjetos)->importar($this->quadro(), [], [[
            'linhas' => [2], 'id' => $projeto->id, 'nome' => 'App Seguro', 'devs' => [], 'logins' => [], 'preenchidos' => [],
            'campos' => ['nome' => 'Trocado', 'status' => 'concluido', 'quadro_id' => 999, 'orientador' => 'Reis'],
        ]]);

        $depois = $projeto->fresh();
        $this->assertSame(['App Seguro', 'nao_iniciado', $this->quadro()->id, 'Reis'], [$depois->nome, $depois->status, $depois->quadro_id, $depois->orientador]);
    }

    // --- Coluna Nome App ---

    public function test_linha_casa_pelo_nome_app_e_cria_projeto_quando_nada_casa(): void
    {
        $fotomac = $this->criar('Fotomac');
        $resultado = $this->analisar([
            ['Nome do Projeto', 'Nome App', 'Curso'],
            ['Identificador de foto', 'Fotomac', 'Marketing'],
            ['Plataforma nova', 'Outro App', 'Direito'],
        ]);

        $this->assertSame([$fotomac->id], array_column($resultado->atualizados, 'id'));
        $this->assertSame('Fotomac', $resultado->atualizados[0]['nome']);
        $this->assertSame(['curso_setor_solicitante' => 'Marketing'], $resultado->atualizados[0]['campos']);
        $this->assertSame(['Plataforma nova'], array_column(array_column($resultado->novos, 'atributos'), 'nome'));
    }

    public function test_cabecalhos_aceitos_para_o_nome_app(): void
    {
        $this->criar('Fotomac');
        foreach (['Nome App', 'Nome do app', 'APP', 'Aplicativo'] as $titulo) {
            $resultado = $this->analisar([['Projeto', $titulo, 'Curso'], ['Identificador de foto', 'fotomac', 'Marketing']]);
            $this->assertCount(1, $resultado->atualizados, $titulo);
            $this->assertSame([], $resultado->colunasIgnoradas, $titulo);
            $this->assertSame(['titulo' => $titulo, 'campo' => 'Nome App'], $resultado->colunasLidas[1], $titulo);
        }
    }

    public function test_casar_pelo_projeto_vale_mais_que_pelo_nome_app(): void
    {
        $alfa = $this->criar('Alfa');
        $this->criar('Beta');
        $resultado = $this->analisar([['Projeto', 'Nome App', 'Curso'], ['Alfa', 'Beta', 'Medicina']]);

        $this->assertSame([$alfa->id], array_column($resultado->atualizados, 'id'));
    }

    public function test_ja_existe_pelo_nome_app_mostra_o_nome_do_projeto_do_sistema(): void
    {
        $this->criar('Fotomac', ['curso_setor_solicitante' => 'Marketing']);
        $resultado = $this->analisar([['Projeto', 'Nome App', 'Curso'], ['Identificador de foto', 'Fotomac', 'Direito']]);

        $this->assertSame([['linha' => 2, 'nome' => 'Fotomac']], $resultado->existentes);
    }

    public function test_linha_sem_projeto_com_nome_app_cria_projeto_com_esse_nome(): void
    {
        $resultado = $this->analisar([['Projeto', 'Nome App', 'Curso'], ['', 'Interpretarte', 'Artes'], ['', '', 'Direito']]);

        $this->assertSame(['Interpretarte'], array_column(array_column($resultado->novos, 'atributos'), 'nome'));
        $this->assertSame([], $resultado->erros);
        $this->assertSame([['linha' => 3, 'quem' => null, 'faltam' => ['Projeto', 'Nome App']]], $resultado->faltando);
    }

    public function test_linha_sem_projeto_com_nome_app_completa_o_que_ja_existe(): void
    {
        $projeto = $this->criar('Interpretarte');
        $resultado = $this->analisar([['Projeto', 'Nome App', 'Curso'], ['', 'interpretarte', 'Artes']]);

        $this->assertSame([], $resultado->novos);
        $this->assertSame([$projeto->id], array_column($resultado->atualizados, 'id'));
    }

    public function test_linhas_que_casam_com_o_mesmo_projeto_pelo_nome_e_pelo_app_se_juntam(): void
    {
        $fotomac = $this->criar('Fotomac');
        $resultado = $this->analisar([
            ['Projeto', 'Nome App', 'Curso', 'Devs'],
            ['Fotomac', '', '', 'Ana'],
            ['Identificador de foto', 'Fotomac', 'Marketing', 'Bia'],
        ]);

        $this->assertSame([], $resultado->novos);
        $this->assertCount(1, $resultado->atualizados);
        $this->assertSame([[2, 3], $fotomac->id, ['Ana', 'Bia'], ['curso_setor_solicitante' => 'Marketing']],
            [$resultado->atualizados[0]['linhas'], $resultado->atualizados[0]['id'], $resultado->atualizados[0]['devs'], $resultado->atualizados[0]['campos']]);
    }

    // Projeto novo: a linha com o nome longo e a que só tem o app são o mesmo projeto (vale o nome da primeira).
    public function test_linhas_novas_ligadas_pelo_nome_app_viram_um_projeto_so(): void
    {
        $resultado = $this->analisar([
            ['Projeto', 'Nome App', 'Curso', 'Devs'],
            ['Aplicativo de Fotos', 'Fotozap', 'Marketing', 'Ana'],
            ['', 'fotozap', '', 'Bia'],
            ['Outro projeto', 'Aplicativo de fotos', '', 'Caio'],
        ]);

        $this->assertCount(1, $resultado->novos);
        $novo = $resultado->novos[0];
        $this->assertSame(['Aplicativo de Fotos', 'Ana, Bia, Caio', [2, 3, 4]], [$novo['atributos']['nome'], $novo['atributos']['devs_texto'], $novo['linhas']]);
    }

    // A planilha da professora (sem coluna de finalidade) reimportada não inventa TCC num projeto sem finalidade.
    public function test_modelo_tcc_sem_coluna_de_finalidade_nao_completa_a_finalidade(): void
    {
        $projeto = $this->criar('App Sem Categoria');
        $resultado = $this->analisar([['ALUNO', 'TIPO', 'TÍTULO', 'ORIENTADOR'], ['Ana', 'Projeto', 'App Sem Categoria', 'Reis']]);

        $this->assertSame($projeto->id, $resultado->atualizados[0]['id']);
        $this->assertSame(['orientador' => 'Reis'], $resultado->atualizados[0]['campos']);
    }

    public function test_guia_tem_a_coluna_nome_app(): void
    {
        $linha = collect(ColunasProjeto::GUIA)->firstWhere('coluna', 'Nome App');
        $this->assertSame(['coluna' => 'Nome App', 'obrigatoria' => false, 'tambem' => 'Nome do app, App, Aplicativo',
            'valores' => 'Nome curto do app (até 120 caracteres), guardado no projeto. Acha o projeto que já existe pelo nome ou pelo nome do app; num projeto sem nome do app, preenche.'], $linha);
    }

    // --- Dev com nome abreviado ---

    // Um nome da planilha cujas palavras aparecem, na ordem e começando pelo primeiro nome, num dev que já está
    // no projeto é o mesmo aluno ("Thiago" = "Thiago José Camelo Nunes"; "Pedro Rosa" = "Pedro Henrique Rosa Cruz").
    public function test_dev_com_nome_abreviado_de_um_que_ja_esta_no_projeto_nao_e_acrescentado(): void
    {
        $projeto = $this->criar('App Devs', ['devs_texto' => 'Thiago José Camelo Nunes, Pedro Henrique Rosa Cruz']);
        $resultado = $this->analisar([['Projeto', 'Devs'], ['App Devs', 'thiago, Pedro Rosa, Thiago Camelo, Rosa, Thiago Nunes José, Henrique Cruz']]);

        $this->assertSame(['Rosa', 'Thiago Nunes José', 'Henrique Cruz'], $resultado->atualizados[0]['devs']);
        $this->assertSame($projeto->id, $resultado->atualizados[0]['id']);
    }

    public function test_dev_abreviado_tambem_nao_entra_na_gravacao(): void
    {
        $projeto = $this->criar('App Devs');
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [['Projeto', 'Devs'], ['App Devs', 'Thiago']]);
        $projeto->update(['devs_texto' => 'Thiago José Camelo Nunes']); // alguém acrescentou o nome completo antes

        $this->assertSame(['importados' => 0, 'atualizados' => 0], $importador->importar($this->quadro(), [], $resultado->atualizados));
        $this->assertSame(['Thiago José Camelo Nunes'], $projeto->fresh()->devs_responsaveis);
    }

    // --- Ponta a ponta: planilha da professora e depois a da CITEC ---

    private function csv(array $linhas, string $nome): UploadedFile
    {
        $texto = implode("\n", array_map(fn ($linha) => implode(';', array_map(fn ($valor) => '"'.str_replace('"', '""', $valor).'"', $linha)), $linhas))."\n";

        return UploadedFile::fake()->createWithContent($nome, $texto);
    }

    public function test_planilha_da_professora_e_depois_a_da_citec_completam_os_projetos_sem_duplicar(): void
    {
        $quadro = $this->quadro();
        $antes = $quadro->projetos()->count();

        Livewire::test(ImportarProjetos::class, ['quadro' => $quadro])
            ->set('arquivo', $this->csv([
                ['ALUNO', 'MATRÍCULA', 'TIPO', 'TÍTULO', 'ORIENTADOR', 'OBSERVAÇÃO'],
                ['Thiago Jose Camelo Nunes', '2021108821', 'Projeto', 'Fotomac', 'Wagner', 'Começa em março'],
                ['Ana Lins', '', 'Projeto', 'Interpretarte', 'Mozart', ''],
                ['Caio Reis', '', 'Artigo', 'Revisão sobre IA', 'Mozart', ''],
            ], 'professora.csv'))
            ->assertCount('novos', 2)
            ->call('importar')
            ->assertSet('importados', 2);
        $this->assertSame([null, null], $quadro->projetos()->whereIn('nome', ['Fotomac', 'Interpretarte'])->pluck('finalidade')->all(),
            'a planilha da professora não tem categoria: a finalidade fica vazia');

        Livewire::test(ImportarProjetos::class, ['quadro' => $quadro])
            ->set('arquivo', $this->csv([
                ['Nome do Projeto', 'Nome App', 'Curso', 'Categoria', 'Professora Responsável', 'Contato', 'Devs', 'Documentação'],
                ['Identificador de foto', 'Fotomac', 'Marketing', 'Interno', 'MOA', '', 'Thiago', 'False'],
                ['', 'Interpretarte', 'Artes', 'CNPq', 'Joana (aluna Bia)', '(82) 0000-0000', 'Ana Lins, Davi', 'True'],
                ['', 'Sênior teste funcional', 'Fisioterapia', '', 'Erika', '', 'Lucas', 'False'],
            ], 'citec.csv'))
            ->assertSet('erros', [])
            ->assertSet('colunasIgnoradas', ['Contato', 'Documentação'])
            ->assertCount('atualizados', 2)
            ->assertCount('novos', 1)
            ->call('importar')
            ->assertSet('importados', 1)
            ->assertSet('alterados', 2);

        $this->assertSame($antes + 3, $quadro->projetos()->count(), 'nenhum projeto duplicado');

        // A categoria vem da planilha da CITEC: a da professora deixou a finalidade vazia.
        $fotomac = $quadro->projetos()->where('nome', 'Fotomac')->sole();
        $this->assertSame(['Marketing', 'uso_interno', 'MOA', null, 'Wagner', ['Thiago Jose Camelo Nunes'], ['2021108821']],
            [$fotomac->curso_setor_solicitante, $fotomac->finalidade, $fotomac->professores_texto, $fotomac->aluno_solicitante,
                $fotomac->orientador, $fotomac->devs_responsaveis, $fotomac->logins_cesmac]);
        $this->assertSame(['Começa em março'], $fotomac->recados()->pluck('texto')->all());

        $interpretarte = $quadro->projetos()->where('nome', 'Interpretarte')->sole();
        $this->assertSame(['Artes', 'outro', 'CNPq', 'Joana', 'Bia', 'Mozart', ['Ana Lins', 'Davi']],
            [$interpretarte->curso_setor_solicitante, $interpretarte->finalidade, $interpretarte->finalidade_outro, $interpretarte->professores_texto,
                $interpretarte->aluno_solicitante, $interpretarte->orientador, $interpretarte->devs_responsaveis]);

        $senior = $quadro->projetos()->where('nome', 'Sênior teste funcional')->sole();
        $this->assertSame(['Fisioterapia', null, 'Erika', ['Lucas']],
            [$senior->curso_setor_solicitante, $senior->finalidade, $senior->professores_texto, $senior->devs_responsaveis]);
    }

    // Retrato do semestre para comparar antes e depois: campos, etapas e quantos recados cada projeto tem.
    private function fotoDoSemestre(Quadro $quadro): array
    {
        return $quadro->projetos()->with('etapas')->withCount('recados')->orderBy('id')->get()
            ->mapWithKeys(fn (Projeto $projeto) => [$projeto->id => [
                ...$projeto->only(['nome', 'devs_responsaveis', 'professor_cliente', 'aluno_solicitante', 'curso_setor_solicitante',
                    'orientador', 'finalidade', 'finalidade_outro', 'status', 'logins_cesmac']),
                'etapas' => $projeto->etapas->pluck('estado', 'nome')->all(),
                'recados' => $projeto->recados_count,
            ]])->all();
    }

    // Reimportar as mesmas planilhas no mesmo semestre não duplica projeto, dev, login nem recado.
    public function test_reimportar_as_planilhas_da_professora_e_da_citec_nao_duplica_nem_altera_nada(): void
    {
        $quadro = $this->quadro();
        $professora = [
            ['ALUNO', 'TIPO', 'TÍTULO', 'ORIENTADOR', 'OBSERVAÇÃO'],
            ['Thiago Jose Camelo Nunes', 'Projeto', 'Fotomac', 'Wagner', 'Começa em março'],
            ['Ana Lins', 'Projeto', 'Interpretarte', 'Mozart', ''],
            ['Davi Souza', 'Projeto', 'Interpretarte', 'Mozart', ''],
            ['Caio Reis', 'Artigo', 'Revisão sobre IA', 'Mozart', ''],
        ];
        $citec = [
            ['Nome do Projeto', 'Nome App', 'Curso', 'Categoria', 'Professora Responsável', 'Contato', 'Devs', 'Documentação'],
            ['Identificador de foto', 'Fotomac', 'Marketing', 'Interno', 'MOA', '', 'Thiago', 'False'],
            ['Interpretarte', '', 'Artes', 'CNPq', 'Joana (aluna Bia)', '(82) 0000-0000', 'Ana Lins, Davi Souza', 'True'],
            ['Sênior teste funcional', '', 'Fisioterapia', '', 'Erika', '', 'Lucas', 'False'],
        ];

        // 1ª rodada: a professora cria Fotomac e Interpretarte; a CITEC completa os dois e cria o Sênior.
        Livewire::test(ImportarProjetos::class, ['quadro' => $quadro])
            ->set('arquivo', $this->csv($professora, 'professora.csv'))
            ->assertCount('novos', 2)
            ->call('importar')
            ->assertSet('importados', 2);
        Livewire::test(ImportarProjetos::class, ['quadro' => $quadro])
            ->set('arquivo', $this->csv($citec, 'citec.csv'))
            ->assertCount('novos', 1)
            ->assertCount('atualizados', 2)
            ->call('importar')
            ->assertSet('importados', 1)
            ->assertSet('alterados', 2);
        $foto = $this->fotoDoSemestre($quadro);
        $total = $quadro->projetos()->count();
        $porNome = array_column($foto, null, 'nome');
        $this->assertSame([['Thiago Jose Camelo Nunes'], 1, ['Ana Lins', 'Davi Souza'], ['Lucas']],
            [$porNome['Fotomac']['devs_responsaveis'], $porNome['Fotomac']['recados'], $porNome['Interpretarte']['devs_responsaveis'],
                $porNome['Sênior teste funcional']['devs_responsaveis']], 'a foto guarda o resultado da 1ª rodada');

        // 2ª rodada: as mesmas planilhas, na mesma ordem.

        foreach (['professora' => $professora, 'citec' => $citec] as $planilha => $linhas) {
            Livewire::test(ImportarProjetos::class, ['quadro' => $quadro])
                ->set('arquivo', $this->csv($linhas, "{$planilha}.csv"))
                ->assertSet('erros', [])
                ->assertSet('novos', [])
                ->assertSet('atualizados', [])
                ->assertCount('existentes', $planilha === 'professora' ? 2 : 3)
                ->call('importar')
                ->assertSet('importados', 0)
                ->assertSet('alterados', 0);
        }

        $this->assertSame($total, $quadro->projetos()->count(), 'nenhum projeto duplicado');
        $this->assertSame($foto, $this->fotoDoSemestre($quadro), 'a segunda rodada não muda nada');
    }

    // --- Tela: prévia e mensagem final ---

    public function test_previa_mostra_os_campos_de_projeto_que_so_tem_campos_a_completar(): void
    {
        $this->criar('Fotomac');
        $this->criar('Interpretarte');

        Livewire::test(ImportarProjetos::class, ['quadro' => $this->quadro()])
            ->set('arquivo', $this->csv([
                ['Nome do Projeto', 'Nome App', 'Curso', 'Categoria'],
                ['Identificador de foto', 'Fotomac', 'Marketing', 'Interno'],
                ['', 'Interpretarte', 'Artes', ''],
            ], 'citec.csv'))
            ->assertSee('2 completados')
            ->assertSee('Vão ser completados (2)')
            ->assertSeeText('Curso: Marketing')
            ->assertSeeText('Finalidade: Uso interno')
            ->assertSeeText('Curso: Artes')
            ->assertDontSeeText('Alunos:')
            ->assertSee('Completar 2 projetos');
    }

    public function test_contador_e_mensagem_final_falam_em_completado_no_singular(): void
    {
        $this->criar('Fotomac');

        Livewire::test(ImportarProjetos::class, ['quadro' => $this->quadro()])
            ->set('arquivo', $this->csv([['Projeto', 'Curso', 'Devs'], ['Fotomac', 'Marketing', 'Thiago']], 'citec.csv'))
            ->assertSee('1 completado')
            ->assertSeeText('Alunos: Thiago')
            ->assertSeeText('Curso: Marketing')
            ->assertSee('Completar 1 projeto')
            ->call('importar')
            ->assertSet('alterados', 1)
            ->assertSee('0 projetos importados para 2026.2; 1 projeto completado.');
    }
}
