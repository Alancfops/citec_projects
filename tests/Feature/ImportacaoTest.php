<?php

namespace Tests\Feature;

use App\Livewire\ImportarProjetos;
use App\Livewire\QuadroProjetos;
use App\Models\Projeto;
use App\Planilhas\ImportadorProjetos;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

// Importar projetos de uma planilha (CSV ou Excel) para o semestre aberto: prévia primeiro, depois grava.
class ImportacaoTest extends TestCase
{
    private function analisar(array $linhas)
    {
        return (new ImportadorProjetos)->analisar($this->quadroDoSemestre('2026.2'), $linhas);
    }

    private function csv(string $conteudo, string $nome = 'projetos.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nome, $conteudo);
    }

    // --- Análise (regras) ---

    public function test_le_as_colunas_pelo_nome_do_cabecalho_em_qualquer_ordem_e_grafia(): void
    {
        $resultado = $this->analisar([
            ['ORIENTADOR', 'Nome do Projeto', 'professor / cliente', 'Devs', 'Curso', 'Aluno solicitante', 'Finalidade', 'Semestre', 'Obs.'],
            ['Prof. Reis', 'App Novo', 'Lima', 'Ana; João', 'Medicina', 'Bia', 'Pós-graduação', '1999.1', 'Começa em março'],
        ]);

        $this->assertSame([], $resultado->erros);
        $this->assertCount(1, $resultado->novos);
        $this->assertSame([
            'nome' => 'App Novo', 'professor_cliente' => 'Lima', 'aluno_solicitante' => 'Bia', 'devs_texto' => 'Ana, João',
            'curso_setor_solicitante' => 'Medicina', 'finalidade' => 'pos_graduacao', 'finalidade_outro' => null, 'orientador' => 'Prof. Reis',
            'logins_texto' => null,
        ], $resultado->novos[0]['atributos']);
        $this->assertSame('Começa em março', $resultado->novos[0]['observacao']); // vira o primeiro recado
    }

    public function test_finalidade_doutorado_e_reconhecida_na_planilha(): void
    {
        $resultado = $this->analisar([
            ['Nome do Projeto', 'Finalidade'],
            ['App A', 'Doutorado'],
            ['App B', ' DOUTOR '],
        ]);

        $this->assertSame([], $resultado->erros);
        $this->assertSame([['doutorado', null], ['doutorado', null]],
            array_map(fn ($novo) => [$novo['atributos']['finalidade'], $novo['atributos']['finalidade_outro']], $resultado->novos));
    }

    // Layout da planilha que o setor já usa ("Projetos TCC 2026 - 2026.1.csv"), com dados fictícios.
    public function test_aceita_a_planilha_do_setor_com_professora_aluno_entre_parenteses_e_devs_com_e(): void
    {
        $resultado = $this->analisar([
            ['Nome do Projeto', 'Curso', 'Categoria', 'Professora Responsável', 'Contato', 'Devs', 'Resumo ?'],
            ["Plataforma de\nensino clínico", 'Odontologia', 'CNPq', 'Joana Prado', '(+55 82 0000-0000)', 'Arthur e Hugo', 'FALSE'],
            ['OdontoGame', 'MPPs', '', 'Evelin (Aluna Thaís)', '', ' Gabriel ', 'FALSE'],
        ]);

        $this->assertSame([], $resultado->erros);
        $this->assertSame(['Categoria', 'Contato', 'Resumo ?'], $resultado->colunasIgnoradas);
        [$primeiro, $segundo] = array_column($resultado->novos, 'atributos');
        $this->assertSame(['Plataforma de ensino clínico', 'Joana Prado', null, 'Arthur, Hugo', 'Odontologia'],
            [$primeiro['nome'], $primeiro['professor_cliente'], $primeiro['aluno_solicitante'], $primeiro['devs_texto'], $primeiro['curso_setor_solicitante']]);
        $this->assertSame(['Evelin', 'Thaís', 'Gabriel'], [$segundo['professor_cliente'], $segundo['aluno_solicitante'], $segundo['devs_texto']]);
    }

    // A prévia mostra de qual coluna da planilha veio cada campo; Semestre (do arquivo exportado) não entra.
    public function test_previa_lista_as_colunas_lidas_e_o_campo_de_cada_uma(): void
    {
        $resultado = $this->analisar([
            ['Nome do Projeto', 'Semestre', 'Professora Responsável', 'Devs', 'Contato', 'Requisitos'],
            ['App', '2026.1', 'Joana', 'Ana', '', 'Concluída'],
        ]);
        $this->assertSame([
            ['titulo' => 'Nome do Projeto', 'campo' => 'Projeto'],
            ['titulo' => 'Professora Responsável', 'campo' => 'Professor(a)'],
            ['titulo' => 'Devs', 'campo' => 'Dev(s)'],
            ['titulo' => 'Requisitos', 'campo' => 'Etapa Requisitos'],
        ], $resultado->colunasLidas);

        // Planilha de TCC: o aluno é quem desenvolve.
        $tcc = $this->analisar([['Aluno', 'Tipo', 'Título'], ['Ana', 'Projeto', 'App']]);
        $this->assertSame(['Dev(s)', 'Tipo (artigos ficam de fora)', 'Projeto'], array_column($tcc->colunasLidas, 'campo'));
    }

    public function test_tela_de_escolher_mostra_as_colunas_que_o_sistema_le(): void
    {
        $html = Livewire::test(ImportarProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.2')])->html();

        $linhas = $this->assertSeletor($html, '#guia-colunas tbody tr', 12); // CITEC: com a linha das matrículas
        $this->assertMatchesRegularExpression('/Projeto.*obrigatória/su', $linhas->eq(0)->text());
        $this->assertMatchesRegularExpression('/Título/', $linhas->eq(0)->text());
        $this->assertMatchesRegularExpression('/Pendente, Em andamento, Em revisão ou Concluída/', $html);
    }

    public function test_previa_mostra_as_colunas_lidas(): void
    {
        $html = Livewire::test(ImportarProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->set('arquivo', $this->csv("Título;Aluno solicitante\nApp Z;Bia\n"))->html();

        $itens = $this->assertSeletor($html, '#colunas-lidas li', 2);
        $this->assertMatchesRegularExpression('/Título\s*→\s*vai para\s*Projeto/u', $itens->eq(0)->text());
        $this->assertSame('Aluno solicitante', trim($itens->eq(1)->text())); // mesmo nome: sem seta
    }

    public function test_finalidade_fora_da_lista_vira_outro_com_o_texto(): void
    {
        $resultado = $this->analisar([['Nome', 'Finalidade'], ['A', 'tcc'], ['B', 'Especialização'], ['C', '']]);
        $this->assertSame([['tcc', null], ['outro', 'Especialização'], [null, null]],
            array_map(fn ($novo) => [$novo['atributos']['finalidade'], $novo['atributos']['finalidade_outro']], $resultado->novos));
    }

    public function test_sem_coluna_de_nome_e_um_erro_geral(): void
    {
        $resultado = $this->analisar([['Projeto X', 'Orientador'], ['a', 'b']]);
        $this->assertSame(['A planilha precisa de uma coluna “Nome do projeto” (ou “Projeto”/“Título”) nas primeiras linhas.'], $resultado->errosGerais);
        $this->assertSame([], $resultado->novos);
    }

    public function test_cabecalho_depois_de_linha_de_resumo_e_achado(): void
    {
        $resultado = $this->analisar([['Projetos do semestre 2026.2. 1 projeto.'], ['Projeto', 'Dev(s)'], ['App X', 'Ana']]);
        $this->assertSame([], $resultado->errosGerais);
        $this->assertCount(1, $resultado->novos);
        $this->assertSame(3, $resultado->novos[0]['linha']);
        $this->assertSame('Ana', $resultado->novos[0]['atributos']['devs_texto']);
    }

    // O arquivo baixado na exportação do quadro volta como está: todos os projetos já existem.
    public function test_arquivo_exportado_do_quadro_reimporta_sem_erro_nem_coluna_ignorada(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        foreach (['csv', 'xlsx'] as $formato) {
            $conteudo = $this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => $formato]))->streamedContent();
            Livewire::test(ImportarProjetos::class, ['quadro' => $quadro])
                ->set('arquivo', UploadedFile::fake()->createWithContent("projetos-2026.2.{$formato}", $conteudo))
                ->assertHasNoErrors()
                ->assertSet('errosGerais', [])
                ->assertSet('novos', [])
                ->assertSet('erros', [])
                ->assertSet('colunasIgnoradas', [])
                ->assertCount('existentes', 12);
        }
    }

    public function test_linhas_vazias_sao_puladas_e_linha_sem_nome_e_erro_com_o_numero_da_linha(): void
    {
        $resultado = $this->analisar([['Nome', 'Orientador'], ['', ''], ['', 'Tacy'], ['Ok', '']]);
        $this->assertCount(1, $resultado->novos);
        $this->assertSame([['linha' => 3, 'mensagens' => ['Projeto: não pode ficar em branco']]], $resultado->erros);
    }

    public function test_projeto_que_ja_existe_no_semestre_fica_de_fora_e_repetido_na_planilha_vira_um(): void
    {
        $resultado = $this->analisar([['Nome'], ['identifica FOTO'], ['Novo'], ['novo']]);
        $this->assertSame(['Novo'], array_column(array_column($resultado->novos, 'atributos'), 'nome'));
        $this->assertSame([3, 4], $resultado->novos[0]['linhas']);
        $this->assertSame([['linha' => 2, 'nome' => 'identifica FOTO']], $resultado->existentes);
    }

    // --- Títulos repetidos e alunos novos em projetos existentes ---

    private const INCLUSAO = 'Inclusão digital e o apoio à tomada de decisão p/ microempreendedores de Maceió (Plat. Web + I.A.)';

    public function test_titulo_repetido_vira_um_projeto_com_os_devs_juntos(): void
    {
        $resultado = $this->analisar([self::CABECALHO_TCC,
            ['Ana', 'Projeto', 'App X', 'Carlos'], ['Bia', 'Projeto', 'app x ', ''], ['ana', 'Projeto', 'App X', 'Mozart']]);

        $this->assertCount(1, $resultado->novos);
        $novo = $resultado->novos[0];
        $this->assertSame(['App X', 'Ana, Bia', 'Carlos'], [$novo['atributos']['nome'], $novo['atributos']['devs_texto'], $novo['atributos']['orientador']]);
        $this->assertSame([2, 3, 4], $novo['linhas']);
    }

    public function test_linha_com_erro_no_grupo_fica_sozinha_nos_erros(): void
    {
        $resultado = $this->analisar([self::CABECALHO_TCC, ['Ana', 'Projeto', 'App X', ''], ['Bia', 'Xyz', 'App X', '']]);

        $this->assertSame('Ana', $resultado->novos[0]['atributos']['devs_texto']);
        $this->assertSame(3, $resultado->erros[0]['linha']);
    }

    public function test_artigo_com_mesmo_titulo_nao_entra_no_grupo(): void
    {
        $resultado = $this->analisar([self::CABECALHO_TCC, ['Caio', 'Artigo', 'App X', ''], ['Ana', 'Projeto', 'App X', '']]);
        $this->assertSame('Ana', $resultado->novos[0]['atributos']['devs_texto']);
        $this->assertSame([3], $resultado->novos[0]['linhas']);
    }

    public function test_projeto_existente_ganha_so_os_alunos_que_faltam(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $antes = $this->projetoChamado(self::INCLUSAO);
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($quadro, [self::CABECALHO_TCC,
            ['joão lima ', 'Projeto', self::INCLUSAO, 'Outro orientador'], ['Thiago', 'Projeto', self::INCLUSAO, '']]);

        $this->assertSame([], $resultado->novos);
        $this->assertSame([], $resultado->existentes);
        $this->assertSame([['linhas' => [2, 3], 'id' => $antes->id, 'nome' => self::INCLUSAO, 'devs' => ['Thiago'], 'logins' => []]], $resultado->atualizados);

        $this->assertSame(['importados' => 0, 'atualizados' => 1], $importador->importar($quadro, $resultado->novos, $resultado->atualizados));
        $depois = $antes->fresh();
        $this->assertSame(['João Lima', 'Rafa Torres', 'Thiago'], $depois->devs_responsaveis);
        $this->assertSame([$antes->orientador, $antes->status, $antes->professor_cliente], [$depois->orientador, $depois->status, $depois->professor_cliente]);
    }

    public function test_modelo_tcc_nao_parte_nome_com_e(): void
    {
        $atributos = $this->analisar([self::CABECALHO_TCC, ['Ana Silva e Souza', 'Projeto', 'App X', '']])->novos[0]['atributos'];
        $this->assertSame('Ana Silva e Souza', $atributos['devs_texto']);
    }

    public function test_dev_com_e_no_nome_reimporta_como_ja_existente(): void
    {
        $this->projetoChamado(self::INCLUSAO)->update(['devs_texto' => 'Pedro Silva e Souza, Rafa Torres']);
        $resultado = $this->analisar([['Projeto', 'Dev(s)'], [self::INCLUSAO, 'Pedro Silva e Souza, Rafa Torres']]);

        $this->assertSame([], $resultado->atualizados);
        $this->assertSame([['linha' => 2, 'nome' => self::INCLUSAO]], $resultado->existentes);
    }

    public function test_planilha_antiga_com_devs_unidos_por_e_acrescenta_so_quem_falta(): void
    {
        $resultado = $this->analisar([['Nome', 'Devs'], [self::INCLUSAO, 'Rafa Torres e Hugo']]);
        $this->assertSame(['Hugo'], $resultado->atualizados[0]['devs']);
    }

    public function test_projeto_existente_sem_aluno_novo_continua_ja_existente(): void
    {
        $resultado = $this->analisar([self::CABECALHO_TCC, ['Rafa Torres', 'Projeto', self::INCLUSAO, '']]);
        $this->assertSame([], $resultado->atualizados);
        $this->assertSame([['linha' => 2, 'nome' => self::INCLUSAO]], $resultado->existentes);
    }

    public function test_importar_nao_duplica_aluno_acrescentado_entre_previa_e_confirmacao(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($quadro, [self::CABECALHO_TCC, ['Thiago', 'Projeto', self::INCLUSAO, '']]);
        $projeto = $this->projetoChamado(self::INCLUSAO);
        $projeto->update(['devs_texto' => 'João Lima, Rafa Torres, thiago']); // alguém acrescentou antes

        $importador->importar($quadro, [], $resultado->atualizados);
        $this->assertSame(['João Lima', 'Rafa Torres', 'thiago'], $projeto->fresh()->devs_responsaveis);
    }

    public function test_estados_das_etapas_e_status(): void
    {
        $resultado = $this->analisar([
            ['Nome', 'Status', 'Requisitos', 'Design', 'Desenvolvimento', 'Validação', 'Publicação'],
            ['Com etapas', '', 'Concluída', 'em revisão', 'Em andamento', '', 'pendente'],
            ['Só status', 'Concluído', '', '', '', '', ''],
            ['Pausado', 'Não finalizado', 'Concluída', '', '', '', ''],
            ['Errado', 'Talvez', 'quase', '', '', '', ''],
        ]);

        $this->assertSame(['requisitos' => 'concluida', 'design' => 'em_revisao', 'desenvolvimento' => 'em_andamento', 'publicacao' => 'pendente'], $resultado->novos[0]['etapas']);
        $this->assertSame(array_fill_keys(['requisitos', 'design', 'desenvolvimento', 'validacao', 'publicacao'], 'concluida'), $resultado->novos[1]['etapas']);
        $this->assertTrue($resultado->novos[2]['nao_finalizado']);
        $this->assertSame(5, $resultado->erros[0]['linha']);
        $this->assertSame(['Status: “Talvez” não é um status válido', 'Requisitos: “quase” não é um estado válido (use Pendente, Em andamento, Em revisão ou Concluída)'], $resultado->erros[0]['mensagens']);
    }

    public function test_coluna_da_etapa_design_aceita_o_rotulo_novo_e_o_antigo(): void
    {
        foreach (['Prototipagem', 'Design'] as $titulo) {
            $resultado = $this->analisar([['Nome', $titulo], ['Com protótipo', 'Concluída']]);
            $this->assertSame('concluida', $resultado->novos[0]['etapas']['design'], $titulo);
        }
    }

    public function test_campo_longo_demais_e_erro(): void
    {
        $resultado = $this->analisar([['Nome', 'Orientador'], ['X', str_repeat('a', 300)]]);
        $this->assertSame(['Orientador: é muito longo (máximo de 255 caracteres)'], $resultado->erros[0]['mensagens']);
    }

    public function test_importar_grava_os_projetos_com_etapas_e_status(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($quadro, [
            ['Nome', 'Devs', 'Requisitos', 'Design', 'Status'],
            ['Importado 1', 'Ana, Bia', 'Concluída', 'Em revisão', ''],
            ['Importado 2', '', '', '', 'Não finalizado'],
        ]);

        $this->assertSame(['importados' => 2, 'atualizados' => 0], $importador->importar($quadro, $resultado->novos));

        $primeiro = Projeto::where('nome', 'Importado 1')->sole();
        $this->assertSame([$quadro->id, ['Ana', 'Bia'], 'em_andamento'], [$primeiro->quadro_id, $primeiro->devs_responsaveis, $primeiro->status]);
        $this->assertSame(['concluida', 'em_revisao', 'pendente', 'pendente', 'pendente'], $primeiro->etapas->pluck('estado')->all());
        $this->assertSame('nao_finalizado', Projeto::where('nome', 'Importado 2')->value('status'));
    }

    // A coluna Observação vira o primeiro recado do projeto importado; longa demais é erro na linha.
    public function test_observacao_da_planilha_vira_recado(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($quadro, [['Nome', 'Observação'], ['Com obs', ' Ligar para o cliente '], ['Sem obs', ''], ['Longa', str_repeat('a', 2001)]]);

        $this->assertSame([['linha' => 4, 'mensagens' => ['Observação: é muito longo (máximo de 2000 caracteres)']]], $resultado->erros);
        $importador->importar($quadro, $resultado->novos);

        $this->assertSame(['Ligar para o cliente'], Projeto::where('nome', 'Com obs')->sole()->recados()->pluck('texto')->all());
        $this->assertSame(0, Projeto::where('nome', 'Sem obs')->sole()->recados()->count());
    }

    public function test_importar_confere_de_novo_os_repetidos(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $importador = new ImportadorProjetos;
        $novos = $importador->analisar($quadro, [['Nome'], ['Duplo']])->novos;
        $quadro->projetos()->create(['nome' => 'duplo']); // outra pessoa importou antes
        $this->assertSame(['importados' => 0, 'atualizados' => 0], $importador->importar($quadro, $novos));
        $this->assertSame(1, Projeto::whereRaw('lower(nome) = ?', ['duplo'])->count());
    }

    // --- Leitura de arquivos ---

    public function test_le_csv_do_excel_brasileiro_com_ponto_e_virgula_e_acentos_em_windows_1252(): void
    {
        $conteudo = mb_convert_encoding("Nome do projeto;Orientador\r\nGestão Acadêmica;João\r\n", 'Windows-1252', 'UTF-8');
        $arquivo = $this->csv($conteudo); // a variável segura o arquivo temporário
        $linhas = (new ImportadorProjetos)->lerArquivo($arquivo->getRealPath(), 'csv');
        $this->assertSame([['Nome do projeto', 'Orientador'], ['Gestão Acadêmica', 'João']], $linhas);
    }

    public function test_le_csv_utf8_com_bom_e_virgula(): void
    {
        $arquivo = $this->csv("\u{FEFF}Nome,Devs\n\"App, com vírgula\",\"Ana, Bia\"\n");
        $linhas = (new ImportadorProjetos)->lerArquivo($arquivo->getRealPath(), 'csv');
        $this->assertSame([['Nome', 'Devs'], ['App, com vírgula', 'Ana, Bia']], $linhas);
    }

    public function test_le_xlsx(): void
    {
        $arquivo = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        $escritor = new Writer;
        $escritor->openToFile($arquivo);
        $escritor->addRow(Row::fromValues(['Nome do projeto', 'Orientador']));
        $escritor->addRow(Row::fromValues(['Planilha Excel', 'Tacy']));
        $escritor->close();

        $this->assertSame([['Nome do projeto', 'Orientador'], ['Planilha Excel', 'Tacy']], (new ImportadorProjetos)->lerArquivo($arquivo, 'xlsx'));
        unlink($arquivo);
    }

    // --- Modelo "TCC" do setor (ALUNO | TIPO | TÍTULO | ORIENTADOR), com dados fictícios ---

    private const CABECALHO_TCC = ['ALUNO', 'TIPO', 'TÍTULO', 'ORIENTADOR'];

    public function test_modelo_tcc_le_so_projetos_e_ignora_artigos_sem_mencionar(): void
    {
        $resultado = $this->analisar([self::CABECALHO_TCC,
            ['Maria Souza', 'Projeto', 'App X', 'Carlos'],
            ['Caio Lins', 'Artigo', 'Revisão sobre IA', 'Mozart'],
            ['Pedro Reis', 'Projeto', 'App Y', 'Wagner'],
        ]);

        $this->assertSame(['App X', 'App Y'], array_column(array_column($resultado->novos, 'atributos'), 'nome'));
        $this->assertSame([], $resultado->erros);
        $this->assertSame([], $resultado->existentes);
        $this->assertStringNotContainsString('Revisão sobre IA', json_encode($resultado, JSON_UNESCAPED_UNICODE));
    }

    public function test_modelo_tcc_aluno_vai_para_devs_e_finalidade_e_tcc(): void
    {
        $atributos = $this->analisar([self::CABECALHO_TCC, ['Maria Souza', 'Projeto', 'App X', 'Carlos']])->novos[0]['atributos'];

        $this->assertSame(['Maria Souza', null, 'tcc', 'Carlos'],
            [$atributos['devs_texto'], $atributos['aluno_solicitante'], $atributos['finalidade'], $atributos['orientador']]);
    }

    public function test_modelo_tcc_tipo_vazio_conta_como_projeto_e_tipo_desconhecido_e_erro(): void
    {
        $resultado = $this->analisar([self::CABECALHO_TCC, ['Ana', '', 'App X', ''], ['Bia', 'Resumo', 'App Y', '']]);

        $this->assertSame(['App X'], array_column(array_column($resultado->novos, 'atributos'), 'nome'));
        $this->assertSame([['linha' => 3, 'mensagens' => ['Tipo: “Resumo” não é Projeto nem Artigo']]], $resultado->erros);
    }

    public function test_sem_coluna_tipo_aluno_continua_aluno_solicitante(): void
    {
        $atributos = $this->analisar([['Projeto', 'Aluno'], ['App X', 'Bia']])->novos[0]['atributos'];
        $this->assertSame(['Bia', null], [$atributos['aluno_solicitante'], $atributos['devs_texto']]);
    }

    public function test_le_xlsx_do_modelo_tcc_so_a_primeira_aba(): void
    {
        $arquivo = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        $escritor = new Writer;
        $escritor->openToFile($arquivo);
        $escritor->getCurrentSheet()->setName('TCC');
        $escritor->addRow(Row::fromValues(self::CABECALHO_TCC));
        $escritor->addRow(Row::fromValues(['Maria Souza', 'Projeto', 'App X', 'Carlos']));
        $escritor->addRow(Row::fromValues(['Pedro Reis', 'Projeto', 'App Y', 'Wagner']));
        $escritor->addNewSheetAndMakeItCurrent()->setName('Pré-Banca');
        $escritor->addRow(Row::fromValues(['Aluno', 'Tema', 'Orientador', 'Banca']));
        $escritor->addRow(Row::fromValues(['Maria Souza', 'App da banca', 'Carlos', 'Mozart e Wagner']));
        $escritor->close();

        $resultado = $this->analisar((new ImportadorProjetos)->lerArquivo($arquivo, 'xlsx'));
        unlink($arquivo);
        $this->assertSame(['App X', 'App Y'], array_column(array_column($resultado->novos, 'atributos'), 'nome'));
    }

    // --- Tela ---

    public function test_painel_de_importar_abre_pelo_quadro(): void
    {
        $html = $this->get('/?painel=importar')->assertOk()->getContent();
        $this->assertSeletor($html, '[role=dialog] h2', 1, 'Importar projetos');
        $this->assertSeletor($html, 'input[type=file]#arquivo[accept]', 1);
        $this->assertSeletor($html, 'a[href="'.route('importacao.modelo', 'xlsx').'"]', 1);
        $this->assertSeletor($html, 'a[href="'.route('importacao.modelo', 'csv').'"]', 1);

        Livewire::test(QuadroProjetos::class)->call('importar')->assertSet('painel', 'importar')->assertSet('projeto', null);
    }

    public function test_enviar_arquivo_mostra_a_previa_e_confirmar_importa(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $tela = Livewire::test(ImportarProjetos::class, ['quadro' => $quadro])
            ->set('arquivo', $this->csv("Nome;Orientador\nNovo A;Tacy\nNovo B;\nIdentifica foto;\n;Sem nome\n"))
            ->assertHasNoErrors()
            ->assertSet('etapa', 'previa')
            ->assertSee('2 projetos novos')
            ->assertSee('1 já existe no semestre')
            ->assertSee('1 linha com erro')
            ->assertSee('Linha 5')
            ->assertDontSee('Colunas ignoradas');
        $this->assertSame(12, $quadro->projetos()->count(), 'nada é gravado antes de confirmar');

        $tela->call('importar')
            ->assertSet('etapa', 'concluida')
            ->assertSee('2 projetos importados para 2026.2')
            ->assertDispatched('projetos-importados');
        $this->assertSame(14, $quadro->projetos()->count());
    }

    public function test_previa_mostra_quem_vai_ganhar_alunos_e_confirmar_atualiza(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        Livewire::test(ImportarProjetos::class, ['quadro' => $quadro])
            ->set('arquivo', $this->csv("ALUNO;TIPO;TÍTULO;ORIENTADOR\nThiago;Projeto;".self::INCLUSAO.";\nNova Dev;Projeto;App Novo;\n"))
            ->assertSee('Vão ganhar alunos (1)')
            ->assertSee('+ Thiago')
            ->assertSee('Importar 1 projeto e atualizar 1')
            ->call('importar')
            ->assertSee('1 projeto importado')
            ->assertSee('1 projeto atualizado');
        $this->assertContains('Thiago', $this->projetoChamado(self::INCLUSAO)->devs_responsaveis);
    }

    public function test_arquivo_de_tipo_errado_e_recusado(): void
    {
        Livewire::test(ImportarProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->set('arquivo', UploadedFile::fake()->create('foto.png', 10, 'image/png'))
            ->assertHasErrors(['arquivo'])
            ->assertSet('etapa', 'escolher');
    }

    public function test_planilha_sem_nenhum_projeto_novo_nao_oferece_importar(): void
    {
        Livewire::test(ImportarProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->set('arquivo', $this->csv("Nome\nIdentifica foto\n"))
            ->assertSet('etapa', 'previa')
            ->assertSee('Nenhum projeto novo nem aluno novo para importar')
            ->assertDontSeeHtml('wire:click="importar"');
    }

    public function test_recomecar_volta_para_a_escolha_do_arquivo(): void
    {
        Livewire::test(ImportarProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->set('arquivo', $this->csv("Nome\nX\n"))
            ->call('recomecar')
            ->assertSet('etapa', 'escolher')
            ->assertSet('novos', []);
    }
}
