<?php

namespace App\Planilhas;

use App\Models\Etapa;
use App\Models\Projeto;
use App\Models\Quadro;
use App\Models\Recado;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use OpenSpout\Reader\XLSX\Reader;

// Lê uma planilha (CSV ou Excel), confere cada linha e grava os projetos novos num semestre.
class ImportadorProjetos
{
    public const MAXIMO_LINHAS = 1000;

    // Campos que a importação preenche num projeto que já existe, só quando estão vazios nele (nunca sobrescreve);
    // Professor(a) é a exceção: como os devs, ganha no fim os nomes que faltam.
    // A finalidade leva junto o texto de "Outro"; o nome do app só entra se não for o nome ou o app de outro projeto.
    private const CAMPOS_COMPLETAVEIS = ['nome_app', 'professores_texto', 'aluno_solicitante', 'curso_setor_solicitante', 'orientador', 'finalidade'];

    // Até onde procurar o cabeçalho (acima dele pode vir a linha de resumo da exportação).
    private const LINHAS_ANTES_DO_CABECALHO = 5;

    private const FINALIDADES = [
        'tcc' => 'tcc',
        'mestrado' => 'mestrado',
        'doutorado' => 'doutorado',
        'doutor' => 'doutorado',
        'pos graduacao' => 'pos_graduacao',
        'posgraduacao' => 'pos_graduacao',
        'pos' => 'pos_graduacao',
        'psic' => 'psic',
        'uso interno' => 'uso_interno',
        'interno' => 'uso_interno',
        'outro' => 'outro',
    ];

    private const ESTADOS = [
        'pendente' => 'pendente',
        'em andamento' => 'em_andamento',
        'andamento' => 'em_andamento',
        'em revisao' => 'em_revisao',
        'revisao' => 'em_revisao',
        'concluida' => 'concluida',
        'concluido' => 'concluida',
    ];

    // Quem é a linha que ainda falta preencher, para a CITEC reconhecer: o primeiro destes campos que estiver preenchido.
    private const CAMPOS_DE_QUEM = ['devs_texto', 'aluno_solicitante', 'professores_texto', 'orientador'];

    private const STATUS = [
        'nao iniciado' => 'nao_iniciado',
        'em andamento' => 'em_andamento',
        'concluido' => 'concluido',
        'concluida' => 'concluido',
        'nao finalizado' => 'nao_finalizado',
    ];

    // Linhas da planilha como listas de textos (a primeira é o cabeçalho).
    public function lerArquivo(string $caminho, string $extensao): array
    {
        return strtolower($extensao) === 'xlsx' ? $this->lerXlsx($caminho) : $this->lerCsv($caminho);
    }

    // $comMatriculas: só a CITEC liga matrículas (Gate matriculas); para os outros a coluna fica entre as ignoradas.
    // $por: a conta que importa; projeto novo em etapa ou status que ela não pode pôr vira erro da linha
    // (ver recusasPorPermissao). Sem conta, não confere (testes das regras da planilha).
    public function analisar(Quadro $quadro, array $linhas, bool $comMatriculas = false, ?Usuario $por = null): ResultadoImportacao
    {
        $resultado = new ResultadoImportacao;
        $linhas = array_slice($linhas, 0, self::MAXIMO_LINHAS + 1);

        // O cabeçalho é a primeira das primeiras linhas com a coluna do nome: o arquivo exportado
        // traz uma linha de resumo acima dele.
        $inicio = null;
        foreach (array_slice($linhas, 0, self::LINHAS_ANTES_DO_CABECALHO, true) as $posicao => $linha) {
            $campos = array_map(fn ($titulo) => ColunasProjeto::campoDoTitulo(trim((string) $titulo)), $linha);
            if (in_array('nome', $campos, true)) {
                $inicio = $posicao;
                break;
            }
        }
        if ($inicio === null) {
            $resultado->errosGerais[] = 'A planilha precisa de uma coluna “Nome do projeto” (ou “Projeto”/“Título”) nas primeiras linhas.';

            return $resultado;
        }

        $titulos = array_map(fn ($titulo) => trim((string) $titulo), $linhas[$inicio]);
        $colunas = array_map(fn ($titulo) => ColunasProjeto::campoDoTitulo($titulo), $titulos);
        if (! $comMatriculas) {
            $colunas = array_map(fn ($campo) => $campo === 'logins_texto' ? null : $campo, $colunas);
        }
        $resultado->colunasIgnoradas = array_values(array_filter($titulos, fn ($titulo, $posicao) => $titulo !== '' && $colunas[$posicao] === null, ARRAY_FILTER_USE_BOTH));

        // Modelo "TCC" do setor: tem a coluna TIPO e o ALUNO é quem desenvolve (não o solicitante).
        $temTipo = in_array('tipo', $colunas, true);
        // Vale a primeira coluna de finalidade (como na leitura das linhas): o nome dela decide o vazio. Sem a coluna,
        // fica vazio (o modelo da professora não tem categoria; a planilha da CITEC completa depois).
        $colunaFinalidade = array_search('finalidade', $colunas, true);
        $finalidadeVaziaViraTcc = $colunaFinalidade !== false && ColunasProjeto::vazioViraTcc($titulos[$colunaFinalidade]);
        $vistos = [];
        $tituloDoCampo = []; // campo => título da coluna (a primeira), para dizer o que falta numa linha
        foreach ($colunas as $posicao => $campo) {
            // Coluna repetida: vale a primeira (como na leitura das linhas).
            $rotulo = $campo === null || isset($vistos[$campo]) ? null : ColunasProjeto::rotuloDoCampo($campo, $temTipo);
            if ($rotulo !== null) {
                $resultado->colunasLidas[] = ['titulo' => $titulos[$posicao], 'campo' => $rotulo];
            }
            if ($campo !== null) {
                $tituloDoCampo[$campo] ??= $titulos[$posicao];
            }
            $vistos[$campo] = true;
        }
        // A coluna do nome (a que falta) vem primeiro na lista do que falta.
        $tituloDoCampo = ['nome' => $tituloDoCampo['nome'], ...$tituloDoCampo];
        $colunasCompletaveis = array_map(fn ($campo) => $campo === 'professores_texto' ? 'professor_cliente' : $campo, self::CAMPOS_COMPLETAVEIS);
        $doQuadro = $quadro->projetos()->get(['id', 'nome', 'devs_responsaveis', 'logins_cesmac', ...$colunasCompletaveis, 'finalidade_outro']);
        $porNome = $doQuadro->keyBy(fn (Projeto $projeto) => ColunasProjeto::normalizar($projeto->nome));
        $porApp = $doQuadro->filter(fn (Projeto $projeto) => filled($projeto->nome_app))->keyBy(fn (Projeto $projeto) => ColunasProjeto::normalizar($projeto->nome_app));
        // Um texto da planilha (Projeto ou Nome App) acha o projeto pelo nome e, se não, pelo nome do app guardado.
        $acharExistente = fn (string $chave) => $chave === '' ? null : $porNome[$chave] ?? $porApp[$chave] ?? null;
        $grupos = [];
        $casados = []; // chave do grupo => projeto que já existe
        $novosPorNome = []; // nome ou Nome App normalizado => chave do grupo novo
        foreach (array_slice($linhas, $inicio + 1, null, true) as $indice => $linha) {
            $numero = $indice + 1; // número da linha na planilha
            $valores = [];
            foreach ($colunas as $posicao => $campo) {
                if ($campo !== null && ! array_key_exists($campo, $valores)) {
                    // Quebras de linha e espaços repetidos dentro da célula viram um espaço só; em Professor(a), a quebra
                    // fora de parênteses separa pessoas (vira ";"); dentro, é do "(aluno ...)".
                    $celula = (string) ($linha[$posicao] ?? '');
                    if ($campo === 'professores_texto') {
                        $celula = preg_replace('/\s*[\r\n]+\s*(?![^(]*\))/u', '; ', trim($celula));
                    }
                    $valores[$campo] = trim(preg_replace('/\s+/u', ' ', $celula));
                }
            }
            if (implode('', $valores) === '') {
                continue;
            }
            $lidos = $valores; // como estão na planilha, antes do modelo TCC mover o aluno para Dev(s)
            if ($temTipo) {
                $tipo = ColunasProjeto::normalizar($valores['tipo'] ?? '');
                if ($tipo === 'artigo') {
                    continue; // artigos não entram no sistema (por enquanto)
                }
                if ($tipo !== '' && $tipo !== 'projeto') {
                    $resultado->erros[] = ['linha' => $numero, 'mensagens' => ["Tipo: “{$valores['tipo']}” não é Projeto nem Artigo"]];

                    continue;
                }
                $valores = $this->doModeloTcc($valores, $finalidadeVaziaViraTcc);
            }

            // Sem Projeto, o Nome App é o nome (linhas da planilha da CITEC que só têm o app).
            $nomeApp = $valores['nome_app'] ?? '';
            if (($valores['nome'] ?? '') === '') {
                $valores['nome'] = $nomeApp;
            }

            [$item, $mensagens] = $this->interpretar($valores, separarPorE: ! $temTipo);
            // Sem o nome e sem outro erro, a linha só não foi preenchida por completo: fica na prévia como "faltando".
            if ($valores['nome'] === '' && array_keys($mensagens) === ['nome']) {
                $resultado->faltando[] = ['linha' => $numero, 'quem' => $this->quem($lidos),
                    'faltam' => array_values(array_filter($tituloDoCampo, fn ($titulo, $campo) => $lidos[$campo] === '', ARRAY_FILTER_USE_BOTH))];

                continue;
            }
            if ($mensagens !== []) {
                $resultado->erros[] = ['linha' => $numero, 'mensagens' => array_values($mensagens)];

                continue;
            }

            // A linha casa com um projeto do semestre pelo Projeto ou, se não, pelo Nome App (cada um comparado com o nome
            // e com o nome do app guardado). Linhas que casam com
            // o mesmo projeto, ou títulos repetidos (dupla/trio, um aluno por linha), viram um grupo só.
            // Projeto novo: também se junta a um grupo novo anterior cujo nome ou Nome App é o Projeto ou o Nome App da linha.
            $nome = ColunasProjeto::normalizar($item['atributos']['nome']);
            $app = ColunasProjeto::normalizar($nomeApp);
            $existente = $acharExistente($nome) ?? $acharExistente($app);
            $chave = $existente ? "existente:{$existente->id}" : $novosPorNome[$nome] ?? $novosPorNome[$app] ?? "novo:{$nome}";
            $grupos[$chave] = isset($grupos[$chave]) ? $this->juntar($grupos[$chave], $numero, $item) : ['linhas' => [$numero], ...$item];
            if ($existente) {
                $casados[$chave] = $existente;
            } else {
                $novosPorNome[$nome] ??= $chave;
                if ($app !== '') {
                    $novosPorNome[$app] ??= $chave;
                }
            }
        }

        // Nomes e apps já tomados (dos projetos do semestre e dos novos da planilha): o nome do app que completa um
        // projeto existente não pode ser um deles.
        $tomados = $this->nomesTomados($doQuadro);
        foreach (array_diff_key($grupos, $casados) as $grupo) {
            $this->tomar($tomados, $grupo['atributos']['nome'], $grupo['atributos']['nome_app'] ?? null);
        }
        foreach ($grupos as $chave => $grupo) {
            $existente = $casados[$chave] ?? null;
            if ($existente === null) {
                $recusas = $por ? $this->recusasPorPermissao($grupo, $por) : [];
                if ($recusas !== []) {
                    $resultado->erros[] = ['linha' => $grupo['linhas'][0], 'mensagens' => $recusas];
                } else {
                    $resultado->novos[] = ['linha' => $grupo['linhas'][0], ...$grupo];
                }

                continue;
            }
            // Projeto que já existe: ganha os alunos e as matrículas que faltam e os campos que estão vazios nele.
            $faltam = $this->devsQueFaltamPorCelula($existente->devs_responsaveis, $grupo['celulas_devs']);
            $loginsQueFaltam = array_values(array_diff(Projeto::loginsDoTexto($grupo['atributos']['logins_texto'] ?? null), $existente->logins_cesmac));
            $campos = $this->camposQueFaltam($existente, $grupo['atributos'], $tomados);
            if ($faltam === [] && $loginsQueFaltam === [] && $campos === []) {
                // Casou pelo Nome App: mostra o nome que está no sistema, não o da planilha.
                $nome = ColunasProjeto::normalizar($grupo['atributos']['nome']) === ColunasProjeto::normalizar($existente->nome) ? $grupo['atributos']['nome'] : $existente->nome;
                $resultado->existentes[] = ['linha' => $grupo['linhas'][0], 'nome' => $nome];
            } else {
                $resultado->atualizados[] = ['linhas' => $grupo['linhas'], 'id' => $existente->id, 'nome' => $existente->nome,
                    'devs' => $faltam, 'logins' => $loginsQueFaltam, 'campos' => $campos, 'preenchidos' => $this->descreverCampos($campos)];
            }
        }
        // Os erros de permissão entram depois dos da leitura: a prévia mostra todos na ordem da planilha.
        usort($resultado->erros, fn (array $a, array $b) => $a['linha'] <=> $b['linha']);

        return $resultado;
    }

    // Projeto novo nasce com as etapas pendentes: cada etapa que a planilha põe em outro estado é uma mudança de
    // etapa (pede "Mudar etapas" e a etapa, como na janela do projeto), e "Não finalizado" pede "Criar e editar
    // projetos" (como o botão "Marcar como não finalizado"). Devolve as mensagens do erro da linha ([] = pode).
    public function recusasPorPermissao(array $novo, Usuario $usuario): array
    {
        $recusas = [];
        $mudancas = [];
        foreach (Etapa::NOMES as $nome) {
            $estado = $novo['etapas'][$nome] ?? 'pendente';
            if ($estado !== 'pendente') {
                $mudancas[$nome] = ['pendente', $estado];
            }
        }
        $bloqueadas = $usuario->etapasQueNaoPodeMudar($mudancas);
        if ($bloqueadas !== []) {
            $recusas[] = 'Etapas: '.lcfirst(Etapa::semPermissaoPara($bloqueadas));
        }
        if (($novo['nao_finalizado'] ?? false) && ! $usuario->pode('editar_projetos')) {
            $recusas[] = 'Status: você não tem permissão para marcar o projeto como Não finalizado';
        }

        return $recusas;
    }

    // Os campos completáveis que estão vazios no projeto e preenchidos na planilha (a finalidade leva o texto de "Outro");
    // em Professor(a), só os nomes que faltam. $tomados: o nome do app que entra passa a ser tomado.
    private function camposQueFaltam(Projeto $projeto, array $atributos, array &$tomados): array
    {
        $campos = [];
        foreach (self::CAMPOS_COMPLETAVEIS as $campo) {
            $falta = $this->valorQueFalta($projeto, $campo, $atributos[$campo] ?? null, $tomados);
            if ($falta !== null) {
                $campos[$campo] = $falta;
                if ($campo === 'finalidade') {
                    $campos['finalidade_outro'] = $atributos['finalidade_outro'] ?? null;
                }
            }
        }

        return $campos;
    }

    // Para a prévia: "Curso: Marketing", "Finalidade: Uso interno" (ou o texto de "Outro").
    private function descreverCampos(array $campos): array
    {
        $descricao = [];
        foreach (array_intersect_key($campos, array_flip(self::CAMPOS_COMPLETAVEIS)) as $campo => $valor) {
            if ($campo === 'finalidade') {
                $valor = $valor === 'outro' ? $campos['finalidade_outro'] : Projeto::ROTULOS_FINALIDADE[$valor];
            }
            $descricao[] = ['rotulo' => ColunasProjeto::ROTULOS[$campo], 'valor' => $valor];
        }

        return $descricao;
    }

    // O que entra no campo do projeto, ou null: em Professor(a), os nomes de $valor que ainda não estão nele; nos
    // outros, $valor se o campo pode ser completado.
    private function valorQueFalta(Projeto $projeto, string $campo, ?string $valor, array &$tomados): ?string
    {
        if ($campo === 'professores_texto') {
            $faltam = $this->professoresQueFaltam($projeto->professor_cliente, Projeto::professoresDoTexto($valor));

            return $faltam === [] ? null : implode(', ', $faltam);
        }

        return $this->podeCompletar($projeto, $campo, $valor, $tomados) ? $valor : null;
    }

    // Os nomes de $novos que ainda não estão em $atuais (que não mudam), sem repetir: a mesma pessoa em $novos fica
    // uma vez só, com o nome mais completo (ver juntarProfessores).
    private function professoresQueFaltam(array $atuais, array $novos): array
    {
        $presentes = array_map(fn (string $nome) => $this->chaveDoProfessor($nome), $atuais);

        return $this->juntarProfessores([], array_filter($novos,
            fn (string $nome) => ! $this->mesmoProfessor($this->chaveDoProfessor($nome), $presentes)));
    }

    // $lista com os nomes de $novos que ainda não estão nela, no fim; o nome que é a versão mais completa de um que
    // já está ("Ana Lima" para "Ana") toma o lugar dele, na mesma posição. Só para nomes da planilha: o projeto
    // que já existe não tem os nomes trocados (ver professoresQueFaltam).
    private function juntarProfessores(array $lista, array $novos): array
    {
        $lista = array_values($lista);
        foreach ($novos as $nome) {
            $chave = $this->chaveDoProfessor($nome);
            foreach ($lista as $posicao => $presente) {
                $chavePresente = $this->chaveDoProfessor($presente);
                if ($chave !== $chavePresente && $this->abreviaAlgum($chavePresente, [$chave])) {
                    $lista[$posicao] = $nome;

                    continue 2;
                }
                if ($this->mesmoProfessor($chave, [$chavePresente])) {
                    continue 2;
                }
            }
            $lista[] = $nome;
        }

        return $lista;
    }

    // A chave (ver chaveDoProfessor) é de alguém de $presentes: o mesmo nome ou o nome abreviado, nos dois sentidos
    // ("Isabele" e "Isabele Souza"; ver abreviaAlgum()).
    private function mesmoProfessor(string $chave, array $presentes): bool
    {
        return in_array($chave, $presentes, true) || $this->abreviaAlgum($chave, $presentes)
            || array_filter($presentes, fn (string $presente) => $this->abreviaAlgum($presente, [$chave])) !== [];
    }

    // "Prof.ª Dr. Henrique Lima (coord. Odontologia)." => "henrique lima": sem o texto entre parênteses, os títulos do
    // começo (Prof./Profa./Profª, Dr./Dra./Drª, Doutor(a), MSc; Me./Esp. só com ponto; "Ma." não, que é também
    // Maria) e o ponto do fim. Se não sobra nada, vale o nome inteiro normalizado.
    private function chaveDoProfessor(string $nome): string
    {
        $chave = ColunasProjeto::normalizar(preg_replace('/\([^)]*\)/u', ' ', $nome));
        $chave = preg_replace('/^(?:(?:(?:prof|professor|dr|doutor)(?:\.?[aªº])?|msc)(?:\.\s*|\s+)|(?:me|esp)\.\s*)+/u', '', $chave);
        $chave = preg_replace('/[\s.,;:]+$/u', '', $chave);

        return $chave !== '' ? $chave : ColunasProjeto::normalizar($nome);
    }

    // O campo está vazio no projeto e preenchido na planilha; o nome do app, também livre (não é o nome nem o app de
    // nenhum projeto, nem o nome do próprio), e então fica tomado.
    private function podeCompletar(Projeto $projeto, string $campo, ?string $valor, array &$tomados): bool
    {
        if (filled($projeto->{$campo}) || blank($valor)) {
            return false;
        }
        if ($campo !== 'nome_app') {
            return true;
        }
        $chave = ColunasProjeto::normalizar($valor);
        if (isset($tomados[$chave])) {
            return false;
        }
        $tomados[$chave] = true;

        return true;
    }

    // Nome e nome do app (normalizados) de cada projeto => true.
    private function nomesTomados(iterable $projetos): array
    {
        $tomados = [];
        foreach ($projetos as $projeto) {
            $this->tomar($tomados, $projeto->nome, $projeto->nome_app);
        }

        return $tomados;
    }

    private function tomar(array &$tomados, ?string ...$textos): void
    {
        foreach ($textos as $texto) {
            if (filled($texto)) {
                $tomados[ColunasProjeto::normalizar($texto)] = true;
            }
        }
    }

    // Preenche no projeto os campos de $campos que ainda estão vazios nele (só os completáveis) e acrescenta os
    // professores que faltam à lista atual; true se mudou algum.
    private function completar(Projeto $projeto, array $campos, array &$tomados): bool
    {
        $mudou = false;
        foreach (self::CAMPOS_COMPLETAVEIS as $campo) {
            $falta = $this->valorQueFalta($projeto, $campo, $campos[$campo] ?? null, $tomados);
            if ($falta !== null) {
                if ($campo === 'professores_texto') {
                    $projeto->professor_cliente = [...$projeto->professor_cliente, ...Projeto::professoresDoTexto($falta)];
                } else {
                    $projeto->{$campo} = $falta;
                }
                if ($campo === 'finalidade') {
                    $projeto->finalidade_outro = $campos['finalidade_outro'] ?? null;
                }
                $mudou = true;
            }
        }

        return $mudou;
    }

    // Cada campo fica com o primeiro valor preenchido; Dev(s) e Professor(a) juntam todos, sem repetir.
    private function juntar(array $grupo, int $numero, array $item): array
    {
        $grupo['linhas'][] = $numero;
        foreach ($item['atributos'] as $campo => $valor) {
            if (blank($grupo['atributos'][$campo] ?? null) && filled($valor)) {
                $grupo['atributos'][$campo] = $valor;
            }
        }
        $devs = $this->listaDevs($grupo['atributos']['devs_texto']);
        $devs = [...$devs, ...$this->devsQueFaltam($devs, $this->listaDevs($item['atributos']['devs_texto']))];
        $grupo['atributos']['devs_texto'] = $devs === [] ? null : implode(', ', $devs);
        $grupo['celulas_devs'] = [...$grupo['celulas_devs'], ...$item['celulas_devs']];
        // Professores: a lista de todas as linhas, sem repetir a mesma pessoa (ver juntarProfessores).
        $professores = Projeto::professoresDoTexto($grupo['atributos']['professores_texto'] ?? null);
        $professores = $this->juntarProfessores($professores, Projeto::professoresDoTexto($item['atributos']['professores_texto'] ?? null));
        $grupo['atributos']['professores_texto'] = $professores === [] ? null : implode(', ', $professores);
        $logins = Projeto::loginsDoTexto(($grupo['atributos']['logins_texto'] ?? '').','.($item['atributos']['logins_texto'] ?? ''));
        $grupo['atributos']['logins_texto'] = $logins === [] ? null : implode(', ', $logins);
        $grupo['etapas'] = $grupo['etapas'] ?: $item['etapas'];
        $grupo['observacao'] = $grupo['observacao'] ?: $item['observacao'];
        $grupo['nao_finalizado'] = $grupo['nao_finalizado'] || $item['nao_finalizado'];

        return $grupo;
    }

    // Comparação com um projeto que já existe: cada nome da planilha conta como presente se o nome
    // inteiro já está em Dev(s) ("Pedro Silva e Souza"); senão, valem as partes ("Arthur e Hugo").
    private function devsQueFaltamPorCelula(array $atuais, array $celulas): array
    {
        $presentes = array_map([ColunasProjeto::class, 'normalizar'], $atuais);
        $novos = [];
        foreach ($celulas as ['nome' => $nome, 'partes' => $partes]) {
            if (! in_array(ColunasProjeto::normalizar($nome), $presentes, true)) {
                array_push($novos, ...$partes);
            }
        }

        return $this->devsQueFaltam($atuais, $novos);
    }

    private function listaDevs(?string $texto): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $texto)), fn ($nome) => $nome !== ''));
    }

    // Os nomes de $novos que ainda não estão em $atuais (sem diferença de acento/maiúsculas), sem repetir. Nome
    // abreviado de quem já está em $atuais também conta como presente (ver abreviaAlgum()).
    private function devsQueFaltam(array $atuais, array $novos): array
    {
        $presentes = array_map([ColunasProjeto::class, 'normalizar'], $atuais);
        $vistos = array_flip($presentes);
        $faltam = [];
        foreach ($novos as $nome) {
            $chave = ColunasProjeto::normalizar($nome);
            if (! isset($vistos[$chave]) && ! $this->abreviaAlgum($chave, $presentes)) {
                $vistos[$chave] = true;
                $faltam[] = $nome;
            }
        }

        return $faltam;
    }

    // "Thiago" e "Thiago Camelo" abreviam "Thiago José Camelo Nunes"; "Pedro Rosa" abrevia "Pedro Henrique Rosa
    // Cruz": o mesmo primeiro nome e as outras palavras inteiras na mesma ordem. "Rosa" sozinho não abrevia
    // (pode ser outra pessoa). Nomes já normalizados.
    private function abreviaAlgum(string $nome, array $presentes): bool
    {
        $palavras = explode(' ', $nome);
        foreach ($presentes as $presente) {
            $outras = explode(' ', $presente);
            if ($outras[0] !== $palavras[0]) {
                continue;
            }
            $posicao = 1;
            foreach (array_slice($palavras, 1) as $palavra) {
                $achada = array_search($palavra, array_slice($outras, $posicao), true);
                if ($achada === false) {
                    continue 2;
                }
                $posicao += $achada + 1;
            }

            return true;
        }

        return false;
    }

    // Grava os projetos novos e completa os existentes (alunos, matrículas, professores e campos vazios) de uma prévia. Confere
    // de novo: alguém pode ter cadastrado o projeto, o aluno ou o campo entre a prévia e a confirmação.
    public function importar(Quadro $quadro, array $novos, array $atualizados = []): array
    {
        return DB::transaction(function () use ($quadro, $novos, $atualizados) {
            // Nome e nome do app de cada projeto do semestre: projeto novo com um deles já existe; app já tomado não entra.
            $existentes = $this->nomesTomados($quadro->projetos()->get(['nome', 'nome_app']));
            $importados = 0;
            $alterados = 0;

            foreach ($atualizados as $atualizado) {
                $projeto = $quadro->projetos()->whereKey($atualizado['id'])->lockForUpdate()->first();
                if ($projeto === null) {
                    continue;
                }
                $faltam = $this->devsQueFaltam($projeto->devs_responsaveis, $atualizado['devs']);
                $loginsQueFaltam = array_values(array_diff($atualizado['logins'] ?? [], $projeto->logins_cesmac));
                $completou = $this->completar($projeto, $atualizado['campos'] ?? [], $existentes);
                if ($faltam !== [] || $loginsQueFaltam !== [] || $completou) {
                    $projeto->devs_responsaveis = [...$projeto->devs_responsaveis, ...$faltam];
                    $projeto->logins_cesmac = [...$projeto->logins_cesmac, ...$loginsQueFaltam];
                    $projeto->saveQuietly();
                    $alterados++;
                }
            }

            foreach ($novos as $novo) {
                $atributos = $novo['atributos'];
                if (isset($existentes[ColunasProjeto::normalizar($atributos['nome'])])) {
                    continue;
                }
                if (isset($existentes[ColunasProjeto::normalizar($atributos['nome_app'] ?? null)])) {
                    $atributos['nome_app'] = null; // cadastrado em outro projeto entre a prévia e a confirmação
                }
                $this->tomar($existentes, $atributos['nome'], $atributos['nome_app'] ?? null);

                $projeto = new Projeto($atributos);
                $quadro->projetos()->save($projeto); // nasce com as etapas pendentes

                foreach ($novo['etapas'] as $nome => $estado) {
                    Etapa::where('projeto_id', $projeto->id)->where('nome', $nome)->update(['estado' => $estado]);
                }
                $projeto->status = $novo['nao_finalizado'] ? 'nao_finalizado' : $projeto->statusPelasEtapas();
                $projeto->saveQuietly();
                if (($novo['observacao'] ?? '') !== '') {
                    $projeto->adicionarRecado($novo['observacao']);
                }
                $importados++;
            }

            return ['importados' => $importados, 'atualizados' => $alterados];
        });
    }

    // O dev/aluno, o(a) professor(a) ou o orientador de uma linha (o primeiro preenchido), ou null.
    private function quem(array $valores): ?string
    {
        foreach (self::CAMPOS_DE_QUEM as $campo) {
            if (($valores[$campo] ?? '') !== '') {
                return $valores[$campo];
            }
        }

        return null;
    }

    // [atributos, etapas, nao_finalizado] de uma linha, ou as mensagens de erro dela (campo => mensagem).
    // $separarPorE: nas planilhas antigas "Arthur e Hugo" são dois devs; no modelo TCC cada célula é
    // um aluno só, e "Ana Silva e Souza" é um nome.
    private function interpretar(array $valores, bool $separarPorE = true): array
    {
        $mensagens = [];

        // Planilha do setor: "Isabele (aluno Luiz Antonio)" = professora + aluno solicitante. Cada pessoa da célula
        // (separadas fora dos parênteses) pode ter a nota; vale o primeiro aluno.
        $aluno = $valores['aluno_solicitante'] ?? '';
        $professores = [];
        foreach (preg_split('/[,;]+(?![^(]*\))/u', $valores['professores_texto'] ?? '') as $pessoa) {
            if (preg_match('/^(.*?)\s*\(\s*alun[oa]s?\s*:?\s*([^)]+?)\s*\)\s*$/iu', trim($pessoa), $partes)) {
                $pessoa = $partes[1];
                $aluno = $aluno !== '' ? $aluno : $partes[2];
            }
            $professores = [...$professores, ...Projeto::professoresDoTexto($pessoa)];
        }
        $professores = $this->juntarProfessores([], $professores); // a mesma pessoa repetida na célula fica uma vez

        $celulasDevs = array_map(fn ($nome) => ['nome' => $nome, 'partes' => $separarPorE ? $this->listaDevs(preg_replace('/\s+e\s+/iu', ',', $nome)) : [$nome]],
            $this->listaDevs(str_replace(';', ',', $valores['devs_texto'] ?? '')));

        $finalidade = $valores['finalidade'] ?? '';
        $chaveFinalidade = self::FINALIDADES[ColunasProjeto::normalizar($finalidade)] ?? null;
        $atributos = Projeto::normalizarEntrada([
            'nome' => $valores['nome'] ?? '',
            // Longo demais para guardar (ex.: a coluna trouxe uma descrição): só serve para casar e como nome.
            'nome_app' => mb_strlen($valores['nome_app'] ?? '') > Projeto::MAXIMO_NOME_APP ? '' : $valores['nome_app'] ?? '',
            // Professores separados por vírgula, ponto e vírgula ou quebra de linha (" e " não separa).
            'professores_texto' => implode(', ', $professores),
            'aluno_solicitante' => $aluno,
            // Devs separados por vírgula, ponto e vírgula ou " e " ("Arthur e Hugo").
            'devs_texto' => implode(',', array_merge(...array_column($celulasDevs, 'partes'))),
            'curso_setor_solicitante' => $valores['curso_setor_solicitante'] ?? '',
            // Texto que não está na lista vira "Outro", guardando o que foi escrito.
            'finalidade' => $finalidade === '' ? '' : ($chaveFinalidade ?? 'outro'),
            'finalidade_outro' => $finalidade !== '' && $chaveFinalidade === null ? $finalidade : '',
            'orientador' => $valores['orientador'] ?? '',
        ]);
        // Matrículas já normalizadas (como ficam gravadas); as inválidas aparecem no erro da linha.
        $loginsTexto = $valores['logins_texto'] ?? '';
        $atributos['logins_texto'] = Projeto::errosNosLogins($loginsTexto) === []
            ? (implode(', ', Projeto::loginsDoTexto($loginsTexto)) ?: null)
            : $loginsTexto;
        $atributos['devs_texto'] = implode(', ', array_filter(array_map('trim', explode(',', (string) $atributos['devs_texto']))));

        // A observação não é campo do projeto: vira o primeiro recado dele.
        $observacao = trim(preg_replace('/\s+/u', ' ', $valores['observacao'] ?? ''));
        $validador = Validator::make([...$atributos, 'observacao' => $observacao === '' ? null : $observacao],
            [...Projeto::regras(), 'observacao' => ['nullable', 'string', 'max:'.Recado::MAXIMO]], Projeto::mensagens());
        foreach ($validador->errors()->messages() as $campo => $lista) {
            $rotulo = ColunasProjeto::ROTULOS[$campo] ?? $campo;
            $mensagens[$campo] = "{$rotulo}: {$lista[0]}";
        }

        $status = null;
        if (($valores['status'] ?? '') !== '') {
            $status = self::STATUS[ColunasProjeto::normalizar($valores['status'])] ?? null;
            if ($status === null) {
                $mensagens['status'] = "Status: “{$valores['status']}” não é um status válido";
            }
        }

        $etapas = [];
        foreach (Etapa::NOMES as $nome) {
            $texto = $valores["etapa:{$nome}"] ?? '';
            if ($texto === '') {
                continue;
            }
            $estado = self::ESTADOS[ColunasProjeto::normalizar($texto)] ?? null;
            if ($estado === null) {
                $mensagens["etapa:{$nome}"] = Etapa::ROTULOS_NOME[$nome].": “{$texto}” não é um estado válido (use Pendente, Em andamento, Em revisão ou Concluída)";
            } else {
                $etapas[$nome] = $estado;
            }
        }
        // Sem as colunas das etapas, o status da planilha define etapas coerentes (como nos dados de exemplo).
        if ($etapas === [] && $status !== null) {
            $etapas = Etapa::estadosIniciais($status);
        }

        $atributos['devs_texto'] = $atributos['devs_texto'] === '' ? null : $atributos['devs_texto'];
        $atributos['professores_texto'] = $atributos['professores_texto'] === '' ? null : $atributos['professores_texto'];

        return [['atributos' => $atributos, 'observacao' => $observacao, 'etapas' => $etapas, 'nao_finalizado' => $status === 'nao_finalizado', 'celulas_devs' => $celulasDevs], $mensagens];
    }

    // No modelo TCC o aluno vai para Dev(s) e, com a coluna Finalidade vazia, o projeto é de TCC (planilhas
    // antigas). Sem a coluna, ou com o nome Categoria, vazio fica vazio.
    private function doModeloTcc(array $valores, bool $finalidadeVaziaViraTcc): array
    {
        $valores['devs_texto'] = implode(', ', array_filter([$valores['devs_texto'] ?? '', $valores['aluno_solicitante'] ?? '']));
        $valores['aluno_solicitante'] = '';
        if ($finalidadeVaziaViraTcc && ($valores['finalidade'] ?? '') === '') {
            $valores['finalidade'] = 'TCC';
        }

        return $valores;
    }

    // CSV salvo pelo Excel brasileiro costuma vir com ";" e em Windows-1252; o nosso sai em UTF-8 com BOM.
    private function lerCsv(string $caminho): array
    {
        $conteudo = (string) file_get_contents($caminho);
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo);
        if (! mb_check_encoding($conteudo, 'UTF-8')) {
            $conteudo = mb_convert_encoding($conteudo, 'UTF-8', 'Windows-1252');
        }

        // Pelas primeiras linhas, não só a primeira: a linha de resumo da exportação não tem separador.
        $inicio = implode("\n", array_slice(preg_split('/\r?\n/', $conteudo), 0, self::LINHAS_ANTES_DO_CABECALHO + 1));
        $separador = substr_count($inicio, ';') > substr_count($inicio, ',') ? ';' : ',';

        $arquivo = fopen('php://temp', 'r+');
        fwrite($arquivo, $conteudo);
        rewind($arquivo);
        $linhas = [];
        while (($linha = fgetcsv($arquivo, null, $separador, '"', '')) !== false) {
            if ($linha !== [null]) {
                $linhas[] = array_map(fn ($valor) => ColunasProjeto::comoEscrito((string) $valor), $linha);
            }
            if (count($linhas) > self::MAXIMO_LINHAS + 1) {
                break;
            }
        }
        fclose($arquivo);

        return $linhas;
    }

    private function lerXlsx(string $caminho): array
    {
        $leitor = new Reader;
        $leitor->open($caminho);
        $linhas = [];
        foreach ($leitor->getSheetIterator() as $planilha) {
            foreach ($planilha->getRowIterator() as $linha) {
                $linhas[] = array_map(fn ($valor) => $valor instanceof \DateTimeInterface ? $valor->format('d/m/Y') : trim(ColunasProjeto::comoEscrito((string) $valor)), $linha->toArray());
                if (count($linhas) > self::MAXIMO_LINHAS + 1) {
                    break 2;
                }
            }
            break; // só a primeira aba
        }
        $leitor->close();

        return $linhas;
    }
}
