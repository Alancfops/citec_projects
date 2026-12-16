<?php

namespace Tests\Feature;

use App\Livewire\FormularioProjeto;
use App\Livewire\TransferirProjeto;
use App\Models\Projeto;
use App\Models\Quadro;
use App\Planilhas\ImportadorProjetos;
use App\Planilhas\ResultadoImportacao;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Tests\TestCase;

// Nome curto do app (projetos.nome_app): a planilha da CITEC traz a ideia/título acadêmico e o Nome App; a da
// professora traz só o TÍTULO, que é o nome do app. O nome_app guardado liga as duas, sem duplicar o projeto.
class NomeAppTest extends TestCase
{
    private const SENIOR = 'Desenvolvimento de um software para avaliação funcional do idoso: sênior teste funcional';

    private function quadro(): Quadro
    {
        return $this->quadroDoSemestre('2026.2');
    }

    private function criar(string $nome, array $atributos = [], ?Quadro $quadro = null): Projeto
    {
        return ($quadro ?? $this->quadro())->projetos()->create(['nome' => $nome, ...$atributos]);
    }

    private function analisar(array $linhas): ResultadoImportacao
    {
        return (new ImportadorProjetos)->analisar($this->quadro(), $linhas);
    }

    private function importar(array $linhas): array
    {
        $resultado = $this->analisar($linhas);

        return (new ImportadorProjetos)->importar($this->quadro(), $resultado->novos, $resultado->atualizados);
    }

    private function erros(array $dados, ?Quadro $quadro = null, ?Projeto $projeto = null): array
    {
        return Validator::make(Projeto::normalizarEntrada($dados), Projeto::regras($quadro, $projeto), Projeto::mensagens())->errors()->toArray();
    }

    // --- Modelo e validação ---

    public function test_nome_app_grava_aparado_e_em_branco_vira_null(): void
    {
        $this->assertSame('Sênior', $this->criar('Com app', ['nome_app' => '  Sênior '])->fresh()->nome_app);
        $this->assertNull($this->criar('Sem app', ['nome_app' => '   '])->fresh()->nome_app);
    }

    public function test_nome_app_e_opcional_e_tem_no_maximo_120_caracteres(): void
    {
        $this->assertSame([], $this->erros(['nome' => 'X', 'nome_app' => '']));
        $this->assertSame([], $this->erros(['nome' => 'X', 'nome_app' => str_repeat('a', 120)]));
        $this->assertSame(['é muito longo (máximo de 120 caracteres)'], $this->erros(['nome' => 'X', 'nome_app' => str_repeat('a', 121)])['nome_app']);
    }

    public function test_nome_app_nao_repete_o_nome_app_nem_o_nome_de_outro_projeto_do_semestre(): void
    {
        $quadro = $this->quadro();
        $alfa = $this->criar('Alfa', ['nome_app' => 'Fotomac']);
        $mensagem = ['já é o nome ou o nome do app de outro projeto deste semestre'];

        $this->assertSame($mensagem, $this->erros(['nome' => 'Novo', 'nome_app' => ' FOTOMÁC '], $quadro)['nome_app']);
        $this->assertSame($mensagem, $this->erros(['nome' => 'Novo', 'nome_app' => 'alfa'], $quadro)['nome_app']);
        $this->assertSame([], $this->erros(['nome' => 'Novo', 'nome_app' => 'Fotozap'], $quadro));
        // O próprio projeto pode manter o app e ter o app igual ao nome.
        $this->assertSame([], $this->erros(['nome' => 'Alfa', 'nome_app' => 'Fotomac'], $quadro, $alfa));
        $this->assertSame([], $this->erros(['nome' => 'Alfa', 'nome_app' => 'Alfa'], $quadro, $alfa));
        // Outro semestre é outro quadro.
        $this->assertSame([], $this->erros(['nome' => 'Novo', 'nome_app' => 'Fotomac'], $this->quadroDoSemestre('2026.1')));
    }

    // A outra mão: o nome não pode ser o nome do app de outro projeto (nome repetido continua como era).
    public function test_nome_nao_pode_ser_o_nome_app_de_outro_projeto_do_semestre(): void
    {
        $quadro = $this->quadro();
        $this->criar('Alfa', ['nome_app' => 'Fotomac']);

        $this->assertSame(['já é o nome do app de outro projeto deste semestre'], $this->erros(['nome' => 'fotomac'], $quadro)['nome']);
        $this->assertSame([], $this->erros(['nome' => 'Fotomac'], $this->quadroDoSemestre('2026.1')));
        $this->assertArrayNotHasKey('nome', $this->erros(['nome' => 'Alfa'], $quadro));
    }

    // Conflito antigo (ex.: projeto transferido antes desta regra) não trava a edição do resto do projeto.
    public function test_valor_que_nao_mudou_nao_e_conferido_de_novo(): void
    {
        $quadro = $this->quadro();
        $this->criar('Fotomac');
        $alfa = $this->criar('Alfa');
        $alfa->forceFill(['nome_app' => 'Fotomac'])->save();
        $beta = $this->criar('Beta');
        $beta->forceFill(['nome' => 'Fotozap'])->save();
        $this->criar('Gama', ['nome_app' => 'Fotozap']);

        $this->assertSame([], $this->erros(['nome' => 'Alfa', 'nome_app' => 'fotomac'], $quadro, $alfa));
        $this->assertSame([], $this->erros(['nome' => 'Fotozap'], $quadro, $beta));
        $this->assertArrayHasKey('nome_app', $this->erros(['nome' => 'Alfa', 'nome_app' => 'Gama'], $quadro, $alfa));
    }

    // --- Formulário ---

    public function test_formulario_cria_e_edita_o_nome_app(): void
    {
        $quadro = $this->quadro();
        Livewire::test(FormularioProjeto::class, ['quadro' => $quadro])
            ->set('nome', self::SENIOR)->set('nome_app', ' Sênior teste funcional ')
            ->call('salvar')->assertHasNoErrors();
        $projeto = Projeto::where('nome', self::SENIOR)->sole();
        $this->assertSame('Sênior teste funcional', $projeto->nome_app);

        Livewire::test(FormularioProjeto::class, ['quadro' => $quadro, 'projeto' => $projeto])
            ->assertSet('nome_app', 'Sênior teste funcional')
            ->set('nome_app', 'Sênior')->call('salvar')->assertHasNoErrors();
        $this->assertSame('Sênior', $projeto->fresh()->nome_app);
    }

    public function test_formulario_recusa_nome_app_de_outro_projeto_do_semestre(): void
    {
        $this->criar('Alfa', ['nome_app' => 'Fotomac']);
        Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadro()])
            ->set('nome', 'Beta')->set('nome_app', 'fotomac')->call('salvar')
            ->assertHasErrors(['nome_app'])->assertDispatched('formulario-com-erro');
        $this->assertFalse(Projeto::where('nome', 'Beta')->exists());
    }

    // --- Importação ---

    public function test_planilha_da_citec_grava_o_nome_app_no_projeto_novo(): void
    {
        $this->assertSame(['importados' => 1, 'atualizados' => 0], $this->importar([
            ['Nome do Projeto', 'Nome App', 'Curso'],
            [self::SENIOR, 'Sênior teste funcional', 'Fisioterapia'],
        ]));

        $this->assertSame('Sênior teste funcional', Projeto::where('nome', self::SENIOR)->sole()->nome_app);
    }

    public function test_planilha_da_professora_casa_pelo_nome_app_e_completa_sem_duplicar(): void
    {
        $projeto = $this->criar(self::SENIOR, ['nome_app' => 'Sênior teste funcional']);
        $resultado = $this->analisar([
            ['ALUNO', 'TIPO', 'TÍTULO', 'ORIENTADOR'],
            ['Aluno X', 'Projeto', 'Sênior teste funcional', 'Mozart'],
        ]);

        $this->assertSame([], $resultado->novos);
        $this->assertSame([[$projeto->id], [self::SENIOR], [['Aluno X']], [['orientador' => 'Mozart']]],
            [array_column($resultado->atualizados, 'id'), array_column($resultado->atualizados, 'nome'),
                array_column($resultado->atualizados, 'devs'), array_column($resultado->atualizados, 'campos')]);

        (new ImportadorProjetos)->importar($this->quadro(), $resultado->novos, $resultado->atualizados);
        $depois = $projeto->fresh();
        $this->assertSame([self::SENIOR, 'Sênior teste funcional', ['Aluno X'], 'Mozart'],
            [$depois->nome, $depois->nome_app, $depois->devs_responsaveis, $depois->orientador]);
        $this->assertSame(1, $this->quadro()->projetos()->where('nome_app', 'Sênior teste funcional')->count());
    }

    public function test_nome_app_da_linha_casa_com_o_nome_app_guardado(): void
    {
        $projeto = $this->criar('Identificador de fotos', ['nome_app' => 'Fotomac']);
        $resultado = $this->analisar([['Projeto', 'Nome App', 'Curso'], ['Outro título para o mesmo app', 'fotomác', 'Direito']]);

        $this->assertSame([], $resultado->novos);
        $this->assertSame([$projeto->id], array_column($resultado->atualizados, 'id'));
    }

    public function test_casado_pelo_nome_app_sem_nada_a_completar_mostra_o_nome_do_sistema(): void
    {
        $this->criar(self::SENIOR, ['nome_app' => 'Sênior teste funcional']);
        $resultado = $this->analisar([['TÍTULO'], ['Sênior teste funcional']]);

        $this->assertSame([['linha' => 2, 'nome' => self::SENIOR]], $resultado->existentes);
    }

    public function test_completa_o_nome_app_vazio_do_projeto_existente(): void
    {
        $projeto = $this->criar(self::SENIOR);
        $resultado = $this->analisar([['Projeto', 'Nome App'], [self::SENIOR, 'Sênior teste funcional']]);

        $this->assertSame(['nome_app' => 'Sênior teste funcional'], $resultado->atualizados[0]['campos']);
        $this->assertSame([['rotulo' => 'Nome App', 'valor' => 'Sênior teste funcional']], $resultado->atualizados[0]['preenchidos']);

        $this->assertSame(['importados' => 0, 'atualizados' => 1],
            (new ImportadorProjetos)->importar($this->quadro(), $resultado->novos, $resultado->atualizados));
        $this->assertSame('Sênior teste funcional', $projeto->fresh()->nome_app);
    }

    public function test_nao_sobrescreve_o_nome_app_ja_preenchido(): void
    {
        $projeto = $this->criar(self::SENIOR, ['nome_app' => 'Sênior']);
        $resultado = $this->analisar([['Projeto', 'Nome App'], [self::SENIOR, 'Outro nome']]);

        $this->assertSame([], $resultado->atualizados);
        $this->assertSame([['linha' => 2, 'nome' => self::SENIOR]], $resultado->existentes);
        $this->assertSame('Sênior', $projeto->fresh()->nome_app);
    }

    // O app da linha já é de outro projeto: completar criaria dois projetos com o mesmo app.
    public function test_nao_completa_com_o_nome_app_de_outro_projeto(): void
    {
        $alfa = $this->criar('Alfa');
        $this->criar('Beta', ['nome_app' => 'Fotomac']);
        $resultado = $this->analisar([['Projeto', 'Nome App', 'Curso'], ['Alfa', 'Fotomac', 'Direito']]);

        $this->assertSame([$alfa->id], array_column($resultado->atualizados, 'id'));
        $this->assertSame(['curso_setor_solicitante' => 'Direito'], $resultado->atualizados[0]['campos']);
    }

    // Linha só com o app (Projeto vazio) casada com o projeto de mesmo nome: o app igual ao nome não é "completado".
    public function test_nome_app_igual_ao_nome_do_proprio_projeto_nao_e_completado(): void
    {
        $this->criar('Interpretarte');
        $resultado = $this->analisar([['Projeto', 'Nome App'], ['', 'Interpretarte']]);

        $this->assertSame([], $resultado->atualizados);
        $this->assertSame([['linha' => 2, 'nome' => 'Interpretarte']], $resultado->existentes);
    }

    // Nome App longo demais para guardar (ex.: a coluna trouxe a descrição): ainda serve para casar e para ser o
    // nome quando o Projeto está vazio, mas não é guardado nem vira erro da linha.
    public function test_nome_app_longo_demais_nao_e_guardado_nem_trava_a_linha(): void
    {
        $longo = str_repeat('Aplicativo de avaliação ', 6);
        $outro = str_repeat('Outro aplicativo longo ', 6);
        $resultado = $this->analisar([['Projeto', 'Nome App'], ['App Curto', $longo], ['', $outro]]);

        $this->assertSame([], $resultado->erros);
        $this->assertSame([['App Curto', null], [trim($outro), null]],
            array_map(fn ($novo) => [$novo['atributos']['nome'], $novo['atributos']['nome_app']], $resultado->novos));
    }

    public function test_nao_transfere_quando_o_nome_ou_o_app_ja_e_usado_no_destino(): void
    {
        $antigo = $this->quadroDoSemestre('2026.1');
        $antigo->projetos()->create(['nome' => 'Fotomac']);
        $antigo->projetos()->create(['nome' => 'Outro', 'nome_app' => 'Sênior']);
        $erro = fn (Projeto $projeto) => Livewire::test(TransferirProjeto::class, ['projeto' => $projeto])->call('abrir')
            ->set('destino', $antigo->id)->call('transferir');

        $comApp = $this->criar('Identificador', ['nome_app' => 'fotomac']);
        $erro($comApp)->assertHasErrors(['destino' => 'O nome ou o nome do app de “Identificador” já é usado por outro projeto em 2026.1.']);
        $nomeDeApp = $this->criar('sênior');
        $erro($nomeDeApp)->assertHasErrors(['destino' => 'O nome ou o nome do app de “sênior” já é usado por outro projeto em 2026.1.']);
        $this->assertSame([$this->quadro()->id, $this->quadro()->id], [$comApp->fresh()->quadro_id, $nomeDeApp->fresh()->quadro_id]);

        $livre = $this->criar('Livre', ['nome_app' => 'Livre App']);
        $erro($livre)->assertHasNoErrors();
        $this->assertSame($antigo->id, $livre->fresh()->quadro_id);
    }

    // --- Exportação e ida e volta ---

    public function test_exportacao_traz_o_nome_app_depois_do_projeto_e_reimporta_sem_duplicar(): void
    {
        $quadro = $this->quadro();
        $this->criar(self::SENIOR, ['nome_app' => 'Sênior teste funcional', 'orientador' => 'Mozart']);
        $conteudo = $this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv']))->assertOk()->streamedContent();
        $linhas = array_map(fn ($linha) => str_getcsv($linha, ';', '"', ''), preg_split('/\r?\n/', trim(substr($conteudo, 3))));

        $this->assertSame(['Semestre', 'Projeto', 'Nome App', 'Dev(s)'], array_slice($linhas[1], 0, 4));
        $senior = collect($linhas)->first(fn ($linha) => ($linha[1] ?? '') === self::SENIOR);
        $this->assertSame('Sênior teste funcional', $senior[2]);

        $total = $quadro->projetos()->count();
        $resultado = (new ImportadorProjetos)->analisar($quadro, $linhas, comMatriculas: true);
        $this->assertSame([], $resultado->novos);
        $this->assertSame([], $resultado->erros);
        $this->assertSame([], $resultado->colunasIgnoradas);
        (new ImportadorProjetos)->importar($quadro, $resultado->novos, $resultado->atualizados);
        $this->assertSame($total, $quadro->projetos()->count());
    }

    public function test_modelo_de_importacao_tem_a_coluna_nome_app(): void
    {
        $conteudo = $this->get(route('importacao.modelo', 'csv'))->assertOk()->streamedContent();
        $cabecalho = str_getcsv(strtok(substr($conteudo, 3), "\r\n"), ';', '"', '');

        $this->assertSame(['Projeto', 'Nome App', 'Dev(s)'], array_slice($cabecalho, 0, 3));
    }

    // --- Busca ---

    public function test_busca_do_quadro_e_busca_geral_acham_pelo_nome_app(): void
    {
        $this->criar(self::SENIOR, ['nome_app' => 'Fotozap Sênior']);

        $this->assertSame([self::SENIOR], $this->quadro()->projetos()->getQuery()->filtrar('fotozap senior')->pluck('nome')->all());
        $this->assertSame([self::SENIOR], Projeto::buscaGeral('FOTOZAP')->pluck('nome')->all());
    }

    // --- Telas ---

    private function html(string $url): string
    {
        $resposta = $this->get($url);
        $resposta->assertOk();

        return $resposta->getContent();
    }

    public function test_formulario_tem_o_campo_nome_do_app_logo_depois_do_nome(): void
    {
        $html = $this->html(route('quadros.show', ['quadro' => $this->quadro(), 'painel' => 'novo']));

        $campo = $this->assertSeletor($html, 'input#nome_app[wire\\:model=nome_app]', 1);
        $this->assertSame((string) Projeto::MAXIMO_NOME_APP, $campo->attr('maxlength'));
        $this->assertSame('nome_app_ajuda', $campo->attr('aria-describedby'));
        $this->assertSeletor($html, 'label[for=nome_app]', 1, 'Nome do app');
        $this->assertSeletor($html, '#nome_app_ajuda', 1, 'Nome curto do app. Serve para juntar o projeto com outras planilhas.');
        $this->assertLessThan(strpos($html, 'id="nome_app"'), strpos($html, 'id="nome"'), 'nome antes do app');
        $this->assertLessThan(strpos($html, 'id="professor_cliente"'), strpos($html, 'id="nome_app"'), 'app logo depois do nome');
    }

    public function test_formulario_mostra_o_erro_do_app_e_do_nome_no_campo(): void
    {
        $this->criar('Alfa', ['nome_app' => 'Fotomac']);

        $html = Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadro()])
            ->set('nome', 'fotomac')->set('nome_app', 'Alfa')->call('salvar')->html();

        foreach (['nome', 'nome_app'] as $campo) {
            $this->assertSame('true', $this->assertSeletor($html, "input#{$campo}", 1)->attr('aria-invalid'));
            $this->assertStringContainsString('text-red-600', $this->assertSeletor($html, "label[for={$campo}]", 1)->attr('class'));
            $this->assertSeletor($html, "#{$campo}_ajuda", 1, '/outro projeto deste semestre/');
        }
    }

    // Com nome_app, o app vira o título e o nome do projeto (o título longo do TCC) vira a descrição embaixo,
    // dentro do mesmo link; sem nome_app, o nome do projeto continua sendo o título e não há descrição.
    public function test_tabela_inverte_titulo_e_descricao_so_quando_ha_nome_app(): void
    {
        $quadro = $this->quadro();
        $com = $this->criar(self::SENIOR, ['nome_app' => 'Sênior teste funcional']);
        $sem = $this->criar('Projeto sem app');

        $tabela = $this->html(route('quadros.show', ['quadro' => $quadro]));
        $linha = $this->assertSeletor($tabela, "#linha-projeto-{$com->id}", 1);
        $this->assertSame('Sênior teste funcional', trim($linha->filter('span > span')->first()->text()), 'o app é o título');
        $descricao = $this->assertSeletor($tabela, "#linha-projeto-{$com->id} [data-nome-projeto]", 1);
        $this->assertSame(self::SENIOR, $descricao->attr('title'));
        $this->assertSame('— '.self::SENIOR, trim($descricao->text()), 'o nome acessível leva "App — Projeto"');
        $this->assertLessThan(strpos($tabela, self::SENIOR, strpos($tabela, "id=\"linha-projeto-{$com->id}\"")),
            strpos($tabela, 'Sênior teste funcional', strpos($tabela, "id=\"linha-projeto-{$com->id}\"")), 'app antes do projeto');

        $this->assertSame('Projeto sem app', trim($this->assertSeletor($tabela, "#linha-projeto-{$sem->id}", 1)->filter('span > span')->first()->text()));
        $this->assertSeletor($tabela, "#linha-projeto-{$sem->id} [data-nome-projeto]", 0);
    }

    public function test_kanban_e_janela_mostram_o_app_como_titulo_e_o_projeto_abaixo(): void
    {
        $quadro = $this->quadro();
        $com = $this->criar(self::SENIOR, ['nome_app' => 'Sênior teste funcional']);
        $sem = $this->criar('Projeto sem app');

        $kanban = $this->html(route('quadros.show', ['quadro' => $quadro, 'visao' => 'etapas']));
        $this->assertSeletor($kanban, "#cartao-projeto-{$com->id} h3", 1, 'Sênior teste funcional');
        $this->assertSeletor($kanban, "#cartao-projeto-{$com->id} [data-nome-projeto]", 1, '— '.self::SENIOR);
        $this->assertSeletor($kanban, "#cartao-projeto-{$sem->id} h3", 1, 'Projeto sem app');
        $this->assertSeletor($kanban, "#cartao-projeto-{$sem->id} [data-nome-projeto]", 0);

        $janela = $this->html(route('quadros.show', ['quadro' => $quadro, 'projeto' => $com->id]));
        $this->assertSeletor($janela, '#painel-titulo', 1, 'Sênior teste funcional');
        $this->assertSeletor($janela, '#painel-nome-projeto', 1, '— '.self::SENIOR);
        $this->assertSeletor($janela, '[role=dialog][aria-labelledby="painel-titulo painel-nome-projeto"]', 1);

        $janela = $this->html(route('quadros.show', ['quadro' => $quadro, 'projeto' => $sem->id]));
        $this->assertSeletor($janela, '#painel-titulo', 1, 'Projeto sem app');
        $this->assertSeletor($janela, '#painel-nome-projeto', 0);
        $this->assertSeletor($janela, '[role=dialog][aria-labelledby=painel-titulo]', 1);
    }

    public function test_busca_e_publicacoes_mostram_o_app_como_titulo(): void
    {
        $this->criar(self::SENIOR, ['nome_app' => 'Fotozap Sênior']);

        $busca = $this->html(route('quadros.show', ['quadro' => $this->quadro(), 'painel' => 'busca', 'busca' => 'fotozap']));
        $this->assertSeletor($busca, '#resultados li strong', 1, 'Fotozap Sênior');
        $this->assertSeletor($busca, '#resultados li [data-nome-projeto]', 1, '— '.self::SENIOR);

        $nossoLar = $this->projetoChamado('Nosso Lar');
        $nossoLar->forceFill(['nome_app' => 'Lar App'])->save();
        $publicacoes = $this->html(route('publicacoes'));
        $this->assertSeletor($publicacoes, "#publicacao-{$nossoLar->id}-nome a", 1, '/^\s*Lar App\s+—\s+Nosso Lar\s*$/');
        $this->assertSeletor($publicacoes, "#publicacao-{$nossoLar->id}-nome [data-nome-projeto]", 1, '— Nosso Lar');
        $agil = $this->projetoChamado('AgilPlack');
        $this->assertSeletor($publicacoes, "#publicacao-{$agil->id}-nome a", 1, 'AgilPlack');

        $janela = $this->html(route('publicacoes', ['projeto' => $nossoLar->id]));
        $this->assertSeletor($janela, '#painel-titulo', 1, 'Lar App');
        $this->assertSeletor($janela, '#painel-nome-projeto', 1, '— Nosso Lar');
    }

    public function test_apresentacao_mostra_o_nome_do_app(): void
    {
        $this->criar(self::SENIOR, ['nome_app' => 'Fotozap Sênior']);

        $mural = $this->html(route('quadros.apresentacao', $this->quadro()));
        $this->assertSeletor($mural, '[data-cartao] [data-app]', 1, '/Fotozap Sênior/');
    }
}
