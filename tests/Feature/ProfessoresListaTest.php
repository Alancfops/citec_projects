<?php

namespace Tests\Feature;

use App\Livewire\FormularioProjeto;
use App\Models\Projeto;
use App\Models\Quadro;
use App\Planilhas\ImportadorProjetos;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

// Professor/Cliente é uma lista de nomes, como os devs: vírgula (ou ponto e vírgula / quebra de linha) separa as pessoas.
class ProfessoresListaTest extends TestCase
{
    private const MIGRACAO = 'migrations/2026_12_16_160000_transforma_professor_cliente_em_lista.php';

    private function quadro(): Quadro
    {
        return $this->quadroDoSemestre('2026.2');
    }

    public function test_migracao_separa_por_virgula_ponto_e_virgula_e_quebra_de_linha_e_volta(): void
    {
        $migracao = require database_path(self::MIGRACAO);
        $migracao->down();
        $textos = ['Ana, Bia', " Caio ;Duda\nEva ", 'Alessandra Pontes e Cláudia Medeiros', 'Fabi,, ;', null, '  ', 'Ana (coord., CITEC), Bia; Caio (x;y)'];
        $ids = collect($textos)->map(fn ($texto, $i) => DB::table('projetos')->insertGetId([
            'quadro_id' => $this->quadro()->id, 'nome' => "P{$i}", 'professor_cliente' => $texto, 'status' => 'nao_iniciado',
        ]));

        $migracao->up();

        $this->assertSame([
            ['Ana', 'Bia'], ['Caio', 'Duda', 'Eva'], ['Alessandra Pontes e Cláudia Medeiros'], ['Fabi'], [], [], ['Ana (coord., CITEC)', 'Bia', 'Caio (x;y)'],
        ], $ids->map(fn ($id) => Projeto::find($id)->professor_cliente)->all());

        $migracao->down();

        $this->assertSame(['Ana, Bia', 'Caio, Duda, Eva', 'Alessandra Pontes e Cláudia Medeiros', 'Fabi', null, null, 'Ana (coord., CITEC), Bia, Caio (x;y)'],
            $ids->map(fn ($id) => DB::table('projetos')->where('id', $id)->value('professor_cliente'))->all());

        $migracao->up();
    }

    public function test_professores_texto_separa_os_nomes_e_ignora_vazios(): void
    {
        $projeto = new Projeto(['professores_texto' => " Ana , ,Bia;Caio\nDuda, Eva e Fabi "]);

        $this->assertSame(['Ana', 'Bia', 'Caio', 'Duda', 'Eva e Fabi'], $projeto->professor_cliente);
        $this->assertSame('Ana, Bia, Caio, Duda, Eva e Fabi', $projeto->professores_texto);
        $this->assertSame([], (new Projeto(['professores_texto' => '  ']))->professor_cliente);
    }

    public function test_professores_persistem_como_lista_no_banco(): void
    {
        $projeto = $this->quadro()->projetos()->create(['nome' => 'Lista', 'professores_texto' => 'Ana, João Lima']);

        $this->assertSame(['Ana', 'João Lima'], $projeto->fresh()->professor_cliente);
        $this->assertSame('{Ana,"João Lima"}', DB::table('projetos')->where('id', $projeto->id)->value('professor_cliente'));
        $this->assertSame([], $this->quadro()->projetos()->create(['nome' => 'Sem'])->fresh()->professor_cliente);
    }

    public function test_formulario_cria_e_edita_com_varios_professores(): void
    {
        Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadro()])
            ->set('nome', 'App Profs')->set('professores_texto', 'Ana, Bia')
            ->call('salvar')->assertHasNoErrors();
        $projeto = Projeto::where('nome', 'App Profs')->sole();
        $this->assertSame(['Ana', 'Bia'], $projeto->professor_cliente);

        Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadro(), 'projeto' => $projeto])
            ->assertSet('professores_texto', 'Ana, Bia')
            ->set('professores_texto', 'Bia , Caio,')
            ->call('salvar')->assertHasNoErrors();
        $this->assertSame(['Bia', 'Caio'], $projeto->fresh()->professor_cliente);
    }

    public function test_busca_acha_qualquer_um_dos_professores(): void
    {
        $projeto = $this->quadro()->projetos()->create(['nome' => 'Busca Profs', 'professores_texto' => 'Zuleica, Ângela Prado']);

        $this->assertContains($projeto->id, $this->quadro()->projetos()->filtrar('angela')->pluck('id')->all());
        $this->assertContains($projeto->id, $this->quadro()->projetos()->filtrar('zuleica')->pluck('id')->all());
    }

    public function test_ordenacao_por_professor_usa_a_lista_com_vazios_no_fim(): void
    {
        $this->quadro()->projetos()->delete();
        $b = $this->quadro()->projetos()->create(['nome' => 'B', 'professores_texto' => 'Bia, Ana']);
        $a = $this->quadro()->projetos()->create(['nome' => 'A', 'professores_texto' => 'Ana, Zé']);
        $vazio = $this->quadro()->projetos()->create(['nome' => 'C']);

        $this->assertSame([$a->id, $b->id, $vazio->id], $this->quadro()->projetos()->filtrar(null, null, 'professor', 'asc')->pluck('id')->all());
        $this->assertSame([$b->id, $a->id, $vazio->id], $this->quadro()->projetos()->filtrar(null, null, 'professor', 'desc')->pluck('id')->all());
    }

    public function test_importacao_separa_os_professores_da_celula(): void
    {
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [
            ['Projeto', 'Professor(a)'],
            ['App Import', "Ana; Bia\nCaio, Duda e Eva"],
            ['App Aluno', 'Isabele, Rita (aluno Luiz)'],
        ]);

        $this->assertSame('Ana, Bia, Caio, Duda e Eva', $resultado->novos[0]['atributos']['professores_texto']);
        $this->assertSame(['Isabele, Rita', 'Luiz'], [$resultado->novos[1]['atributos']['professores_texto'], $resultado->novos[1]['atributos']['aluno_solicitante']]);

        $importador->importar($this->quadro(), $resultado->novos);

        $this->assertSame(['Ana', 'Bia', 'Caio', 'Duda e Eva'], Projeto::where('nome', 'App Import')->sole()->professor_cliente);
        $this->assertSame(['Isabele', 'Rita'], Projeto::where('nome', 'App Aluno')->sole()->professor_cliente);
    }

    public function test_importacao_tira_o_aluno_entre_parenteses_mesmo_com_quebra_de_linha(): void
    {
        $resultado = (new ImportadorProjetos)->analisar($this->quadro(), [
            ['Projeto', 'Professor(a)'],
            ['App 1', "Isabele (aluno Luiz)\nMarcos"],
            ['App 2', "Isabele (aluno\nLuiz, Ana)"],
        ]);

        $atributos = array_map(fn ($novo) => [$novo['atributos']['professores_texto'], $novo['atributos']['aluno_solicitante']], $resultado->novos);
        $this->assertSame([['Isabele, Marcos', 'Luiz'], ['Isabele', 'Luiz, Ana']], $atributos);
    }

    public function test_importacao_nao_separa_a_virgula_de_dentro_dos_parenteses_que_nao_sao_de_aluno(): void
    {
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [
            ['Projeto', 'Professor(a)'],
            ['App Coord', 'Ana (coord., CITEC), Bia'],
        ]);

        $this->assertSame(['Ana (coord., CITEC), Bia', ''],
            [$resultado->novos[0]['atributos']['professores_texto'], $resultado->novos[0]['atributos']['aluno_solicitante'] ?? '']);

        $importador->importar($this->quadro(), $resultado->novos);

        $this->assertSame(['Ana (coord., CITEC)', 'Bia'], Projeto::where('nome', 'App Coord')->sole()->professor_cliente);
    }

    public function test_professores_texto_nao_separa_dentro_dos_parenteses(): void
    {
        $this->assertSame(['Ana (coord.; CITEC)', 'Bia'], Projeto::professoresDoTexto('Ana (coord.; CITEC), Bia'));
    }

    public function test_importacao_junta_os_professores_das_linhas_do_mesmo_projeto(): void
    {
        $resultado = (new ImportadorProjetos)->analisar($this->quadro(), [
            ['Projeto', 'Professor(a)'],
            ['App X', 'Ana'],
            ['App X', 'Bia, ana'],
        ]);

        $this->assertSame('Ana, Bia', $resultado->novos[0]['atributos']['professores_texto']);
    }

    public function test_nome_de_professor_longo_demais_e_recusado(): void
    {
        Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadro()])
            ->set('nome', 'App Longo')->set('professores_texto', 'Ana, '.str_repeat('x', 256))
            ->call('salvar')->assertHasErrors(['professores_texto']);

        $resultado = (new ImportadorProjetos)->analisar($this->quadro(), [['Projeto', 'Professor(a)'], ['App Longo', str_repeat('y', 256)]]);
        $this->assertSame([], $resultado->novos);
        $this->assertStringStartsWith('Professor(a):', $resultado->erros[0]['mensagens'][0]);
    }

    // --- Reimportação: os professores que faltam são acrescentados no fim, como os devs ---

    public function test_importacao_da_lista_inteira_a_projeto_sem_professor(): void
    {
        $vazio = $this->quadro()->projetos()->create(['nome' => 'Sem Prof']);
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [['Projeto', 'Professor(a)'], ['sem prof', 'Ana, Bia']]);

        $this->assertSame([['linhas' => [2], 'id' => $vazio->id, 'nome' => 'Sem Prof', 'devs' => [], 'logins' => [],
            'campos' => ['professores_texto' => 'Ana, Bia'], 'preenchidos' => [['rotulo' => 'Professor(a)', 'valor' => 'Ana, Bia']]]], $resultado->atualizados);

        $importador->importar($this->quadro(), [], $resultado->atualizados);

        $this->assertSame(['Ana', 'Bia'], $vazio->fresh()->professor_cliente);
    }

    public function test_importacao_acrescenta_so_os_professores_que_faltam_e_a_previa_mostra_so_eles(): void
    {
        $projeto = $this->quadro()->projetos()->create(['nome' => 'Com Prof', 'professores_texto' => 'Prof. Carlos']);
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [['Projeto', 'Professor(a)'], ['com prof', 'Prof. Carlos, Prof. Maria']]);

        $this->assertSame([], $resultado->existentes);
        $this->assertSame([['linhas' => [2], 'id' => $projeto->id, 'nome' => 'Com Prof', 'devs' => [], 'logins' => [],
            'campos' => ['professores_texto' => 'Prof. Maria'], 'preenchidos' => [['rotulo' => 'Professor(a)', 'valor' => 'Prof. Maria']]]], $resultado->atualizados);

        $this->assertSame(['importados' => 0, 'atualizados' => 1], $importador->importar($this->quadro(), [], $resultado->atualizados));
        $this->assertSame(['Prof. Carlos', 'Prof. Maria'], $projeto->fresh()->professor_cliente);
    }

    public function test_importacao_nao_reordena_nem_apaga_os_professores_do_projeto(): void
    {
        $projeto = $this->quadro()->projetos()->create(['nome' => 'Ordem', 'professores_texto' => 'Bia, Ana, Zé']);
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [['Projeto', 'Professor(a)'], ['Ordem', 'Caio, Ana'], ['Ordem', 'caio; Bia; Duda']]);

        $this->assertSame([['rotulo' => 'Professor(a)', 'valor' => 'Caio, Duda']], $resultado->atualizados[0]['preenchidos']);
        $importador->importar($this->quadro(), [], $resultado->atualizados);

        $this->assertSame(['Bia', 'Ana', 'Zé', 'Caio', 'Duda'], $projeto->fresh()->professor_cliente);
    }

    public function test_professor_com_caixa_acento_e_espacos_diferentes_nao_duplica(): void
    {
        $projeto = $this->quadro()->projetos()->create(['nome' => 'Acentos', 'professores_texto' => 'Ângela Prado']);
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [['Projeto', 'Professor(a)'], ['Acentos', ' ANGELA   prado , Márcio']]);

        $this->assertSame([['rotulo' => 'Professor(a)', 'valor' => 'Márcio']], $resultado->atualizados[0]['preenchidos']);
        $importador->importar($this->quadro(), [], $resultado->atualizados);

        $this->assertSame(['Ângela Prado', 'Márcio'], $projeto->fresh()->professor_cliente);
    }

    public function test_nenhum_professor_faltando_fica_em_ja_existe(): void
    {
        $projeto = $this->quadro()->projetos()->create(['nome' => 'Completo', 'professores_texto' => 'Ana, Bia']);
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [['Projeto', 'Professor(a)'], ['Completo', 'bia'], ['Completo', 'ANA']]);

        $this->assertSame([], $resultado->atualizados);
        $this->assertSame([['linha' => 2, 'nome' => 'Completo']], $resultado->existentes);
        $importador->importar($this->quadro(), [], $resultado->atualizados);
        $this->assertSame(['Ana', 'Bia'], $projeto->fresh()->professor_cliente);
    }

    // Nome abreviado (nos dois sentidos) e título (Prof./Profa./Dr./Dra.) não fazem de alguém outra pessoa.
    public function test_professor_abreviado_ou_com_titulo_nao_duplica(): void
    {
        $projeto = $this->quadro()->projetos()->create(['nome' => 'Abrev', 'professores_texto' => 'Isabele Souza, Prof. Carlos, Bia, Dra. Rita Melo']);
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [['Projeto', 'Professor(a)'], ['Abrev', 'Isabele, Carlos, Bia Costa, Profa. Rita, Prof. Dr. Ana']]);

        $this->assertSame([['rotulo' => 'Professor(a)', 'valor' => 'Prof. Dr. Ana']], $resultado->atualizados[0]['preenchidos']);
        $importador->importar($this->quadro(), [], $resultado->atualizados);

        $this->assertSame(['Isabele Souza', 'Prof. Carlos', 'Bia', 'Dra. Rita Melo', 'Prof. Dr. Ana'], $projeto->fresh()->professor_cliente);
    }

    public function test_titulos_com_ordinal_e_de_mestre_ou_especialista_tambem_sao_ignorados(): void
    {
        $projeto = $this->quadro()->projetos()->create(['nome' => 'Titulos', 'professores_texto' => 'Maria Lima, João Reis, Rui Melo, Tânia Paz, Caio']);
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [['Projeto', 'Professor(a)'], ['Titulos', 'Profª Maria Lima; Me. João Reis; Esp. Rui Melo; Prof.ª Dr.ª Tânia Paz; Caio.']]);

        $this->assertSame([], $resultado->atualizados);
        $this->assertSame([['linha' => 2, 'nome' => 'Titulos']], $resultado->existentes);
    }

    // "Ma." é também Maria abreviado: não é tirado como título.
    public function test_ma_ponto_nao_e_tratado_como_titulo(): void
    {
        $projeto = $this->quadro()->projetos()->create(['nome' => 'Maria', 'professores_texto' => 'Ma. Silva']);
        $resultado = (new ImportadorProjetos)->analisar($this->quadro(), [['Projeto', 'Professor(a)'], ['Maria', 'Silva Pereira']]);

        $this->assertSame([['rotulo' => 'Professor(a)', 'valor' => 'Silva Pereira']], $resultado->atualizados[0]['preenchidos'] ?? null);
    }

    // Projeto novo (e nomes repetidos na planilha): o nome mais completo toma o lugar do abreviado, na mesma posição.
    public function test_na_planilha_o_nome_completo_substitui_o_abreviado_na_mesma_posicao(): void
    {
        $existente = $this->quadro()->projetos()->create(['nome' => 'Existente', 'professores_texto' => 'Rui']);
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [
            ['Projeto', 'Professor(a)'],
            ['Novo Junta', 'Ana, Bia'],
            ['Novo Junta', 'Ana Lima; Bia'],
            ['Novo Celula', 'Carlos, Dra. Eva, Prof. Carlos Souza, carlos'],
            ['Existente', 'Rui Melo, Zé, Zé Reis'],
        ]);

        $this->assertSame(['Ana Lima, Bia', 'Prof. Carlos Souza, Dra. Eva'],
            array_map(fn ($novo) => $novo['atributos']['professores_texto'], $resultado->novos));
        // No projeto que já existe o nome guardado não muda; só entra o que falta (já no nome mais completo).
        $this->assertSame([['rotulo' => 'Professor(a)', 'valor' => 'Zé Reis']], $resultado->atualizados[0]['preenchidos']);
        $importador->importar($this->quadro(), $resultado->novos, $resultado->atualizados);
        $this->assertSame(['Rui', 'Zé Reis'], $existente->fresh()->professor_cliente);
    }

    // O texto entre parênteses do nome guardado não entra na comparação (e o valor guardado não muda).
    public function test_parenteses_do_nome_guardado_nao_contam_na_comparacao(): void
    {
        $projeto = $this->quadro()->projetos()->create(['nome' => 'Parenteses', 'professores_texto' => 'Henrique (coord. Odontologia)']);
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [['Projeto', 'Professor(a)'], ['Parenteses', 'Henrique']]);

        $this->assertSame([], $resultado->atualizados);
        $this->assertSame([['linha' => 2, 'nome' => 'Parenteses']], $resultado->existentes);
        $this->assertSame(['Henrique (coord. Odontologia)'], $projeto->fresh()->professor_cliente);
    }

    public function test_mesmo_primeiro_nome_com_sobrenome_diferente_e_outra_pessoa(): void
    {
        $projeto = $this->quadro()->projetos()->create(['nome' => 'Homonimos', 'professores_texto' => 'Carlos Lima']);
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [['Projeto', 'Professor(a)'], ['Homonimos', 'Carlos Souza']]);

        $this->assertSame([['rotulo' => 'Professor(a)', 'valor' => 'Carlos Souza']], $resultado->atualizados[0]['preenchidos']);
        $importador->importar($this->quadro(), [], $resultado->atualizados);

        $this->assertSame(['Carlos Lima', 'Carlos Souza'], $projeto->fresh()->professor_cliente);
    }

    // Entre a prévia e a confirmação alguém mexeu nos professores: grava a lista atual + os que ainda faltam.
    public function test_gravacao_acrescenta_a_lista_atual_do_banco(): void
    {
        $projeto = $this->quadro()->projetos()->create(['nome' => 'Corrida', 'professores_texto' => 'Carlos']);
        $outro = $this->quadro()->projetos()->create(['nome' => 'Corrida 2', 'professores_texto' => 'Carlos']);
        $importador = new ImportadorProjetos;
        $resultado = $importador->analisar($this->quadro(), [['Projeto', 'Professor(a)'], ['Corrida', 'Carlos, Maria, Rui'], ['Corrida 2', 'Maria']]);
        $projeto->update(['professores_texto' => 'Carlos, João, MARIA']);
        $outro->update(['professores_texto' => 'Carlos, Maria']);

        $this->assertSame(['importados' => 0, 'atualizados' => 1], $importador->importar($this->quadro(), [], $resultado->atualizados));
        $this->assertSame(['Carlos', 'João', 'MARIA', 'Rui'], $projeto->fresh()->professor_cliente);
        $this->assertSame(['Carlos', 'Maria'], $outro->fresh()->professor_cliente);
    }

    public function test_exportacao_junta_os_professores_com_virgula(): void
    {
        $this->quadro()->projetos()->create(['nome' => 'Export Profs', 'professores_texto' => 'Ana; Bia']);

        $csv = $this->get(route('quadros.exportar', ['quadro' => $this->quadro(), 'formato' => 'csv', 'q' => 'Export Profs']))->streamedContent();
        $this->assertStringContainsString('Ana, Bia', $csv);

        $pdf = $this->get(route('quadros.exportar', ['quadro' => $this->quadro(), 'formato' => 'pdf', 'q' => 'Export Profs']));
        $pdf->assertOk();
    }
}
