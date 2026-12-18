<?php

namespace App\Planilhas;

use App\Models\Etapa;
use App\Models\Projeto;
use Normalizer;

// As colunas da planilha de projetos: a mesma ordem na exportação e no modelo de importação; a leitura
// aceita outras grafias e ordens do cabeçalho (os dois modelos de planilha do setor e as antigas).
class ColunasProjeto
{
    // Campo => rótulo exportado, na ordem da planilha: só o que aparece nos dois modelos do setor
    // (sem Contato), mais o Nome App (para a planilha exportada voltar sem duplicar). A última coluna é o Status.
    public const CAMPOS = [
        'nome' => 'Projeto',
        'nome_app' => 'Nome App',
        'devs_texto' => 'Dev(s)',
        'professores_texto' => 'Professor(a)',
        'aluno_solicitante' => 'Aluno solicitante',
        'curso_setor_solicitante' => 'Curso',
        'orientador' => 'Orientador',
    ];

    // Matrículas e usuários CESMAC com acesso ao projeto: só na planilha da CITEC (Gate matriculas; dado pessoal),
    // antes da última coluna.
    public const MATRICULAS = 'Matrículas';

    // Hash do projeto: na exportação da CITEC (Gate hash), logo depois das Matrículas. Não entra no modelo
    // de importação e a importação não lê (ver SINONIMOS).
    public const HASH = 'Hash';

    // Rótulos das mensagens de erro da importação (inclui os campos que a planilha ainda pode trazer).
    public const ROTULOS = [
        ...self::CAMPOS,
        'logins_texto' => self::MATRICULAS,
        'finalidade' => 'Finalidade',
        'finalidade_outro' => 'Finalidade',
        'observacao' => 'Observação',
        'status' => 'Status',
    ];

    // Guia da tela de importar (o que a planilha pode ter): coluna, outros nomes aceitos no cabeçalho e o
    // que escrever nela. Só a primeira é obrigatória. Acompanha SINONIMOS e as listas do ImportadorProjetos.
    public const GUIA = [
        ['coluna' => 'Projeto', 'obrigatoria' => true, 'tambem' => 'Nome do projeto, Título', 'valores' => 'O nome do projeto. Nome repetido em várias linhas vira um projeto só.'],
        ['coluna' => 'Nome App', 'obrigatoria' => false, 'tambem' => 'Nome do app, App, Aplicativo', 'valores' => 'Nome curto do app (até 120 caracteres), guardado no projeto. Acha o projeto que já existe pelo nome ou pelo nome do app; num projeto sem nome do app, preenche.'],
        ['coluna' => 'Dev(s)', 'obrigatoria' => false, 'tambem' => 'Devs, Desenvolvedores', 'valores' => 'Nomes separados por vírgula, ponto e vírgula ou “e”.'],
        ['coluna' => 'Professor(a)', 'obrigatoria' => false, 'tambem' => 'Professor, Professora responsável, Cliente', 'valores' => 'Nomes separados por vírgula, ponto e vírgula ou quebra de linha (“e” não separa). “Isabele (aluno Luiz)” separa professora e aluno solicitante.'],
        ['coluna' => 'Aluno solicitante', 'obrigatoria' => false, 'tambem' => 'Aluno, Solicitante', 'valores' => 'Na planilha de TCC (com a coluna Tipo), o Aluno entra como dev.'],
        ['coluna' => 'Curso', 'obrigatoria' => false, 'tambem' => 'Setor, Curso/setor', 'valores' => 'Texto livre.'],
        ['coluna' => 'Orientador', 'obrigatoria' => false, 'tambem' => 'Orientadora', 'valores' => 'Texto livre.'],
        ['coluna' => 'Finalidade', 'obrigatoria' => false, 'tambem' => 'Categoria', 'valores' => 'TCC, Mestrado, Doutorado, Pós-graduação, PSIC ou Uso interno (ou Interno); outro texto vira “Outro”. Na planilha de TCC, a coluna Finalidade vazia vira TCC; sem essa coluna ou com o nome Categoria, fica sem finalidade.'],
        ['coluna' => 'Observação', 'obrigatoria' => false, 'tambem' => 'Obs, Observações, Comentários', 'valores' => 'Texto livre.'],
        ['coluna' => 'Matrículas', 'obrigatoria' => false, 'tambem' => 'Matrícula, Login CESMAC, Acesso CESMAC', 'valores' => 'Matrículas ou usuários CESMAC dos devs e do cliente, separados por vírgula. Com o perfil Desenvolvedor ou Cliente, eles veem só esse projeto.'],
        ['coluna' => 'Status', 'obrigatoria' => false, 'tambem' => 'Situação', 'valores' => 'Não iniciado, Em andamento, Concluído ou Não finalizado.'],
        ['coluna' => 'Requisitos, Prototipagem, Desenvolvimento, Validação', 'obrigatoria' => false, 'tambem' => 'Design (no lugar de Prototipagem)', 'valores' => 'Uma coluna por etapa: Pendente, Em andamento, Em revisão ou Concluída.'],
        ['coluna' => 'Tipo', 'obrigatoria' => false, 'tambem' => '', 'valores' => 'Planilha de TCC: Projeto ou Artigo; os artigos ficam de fora.'],
    ];

    // O guia da tela de importar: sem a linha das matrículas fora da CITEC (a coluna é ignorada).
    public static function guia(bool $comMatriculas): array
    {
        return array_values(array_filter(self::GUIA, fn (array $coluna) => $comMatriculas || $coluna['coluna'] !== self::MATRICULAS));
    }

    // Grafias aceitas no cabeçalho (já normalizadas: minúsculas, sem acento, só letras e números).
    private const SINONIMOS = [
        'nome' => ['nome', 'nomedoprojeto', 'projeto', 'nomeprojeto', 'titulo'],
        // Nome curto do app (planilha da CITEC): fica guardado, acha o projeto que já existe e é o nome quando o Projeto está vazio.
        'nome_app' => ['nomeapp', 'nomedoapp', 'app', 'aplicativo'],
        'professores_texto' => ['professorcliente', 'professor', 'cliente', 'professoracliente', 'professora', 'professorresponsavel', 'professoraresponsavel', 'responsavel'],
        'aluno_solicitante' => ['alunosolicitante', 'aluno', 'alunoa', 'solicitante'],
        'devs_texto' => ['devs', 'dev', 'desenvolvedor', 'desenvolvedores', 'devsresponsaveis', 'devresponsavel'],
        'curso_setor_solicitante' => ['cursosetor', 'curso', 'setor', 'cursosetorsolicitante', 'setorsolicitante'],
        // "Categoria" (modelo de TCC do setor: quem pediu o projeto) também é a finalidade; ver vazioViraTcc().
        'finalidade' => ['finalidade', 'categoria'],
        'orientador' => ['orientador', 'orientadora', 'orientacao'],
        'observacao' => ['observacao', 'observacoes', 'obs', 'observacoesgerais', 'comentario', 'comentarios', 'nota', 'notas', 'anotacoes'],
        'status' => ['status', 'situacao'],
        'logins_texto' => ['matriculas', 'matricula', 'logincesmac', 'loginscesmac', 'acessocesmac', 'usuariocesmac', 'usuarioscesmac'],
        'semestre' => ['semestre'],
        // Modelo "TCC" do setor: Projeto ou Artigo.
        'tipo' => ['tipo'],
        'transferido_de' => ['transferidode', 'semestredeorigem', 'origem'],
        // Vem no arquivo exportado: reconhecida para não aparecer entre as ignoradas, mas não é importada.
        'hash' => ['hash'],
        // Etapa que saiu do fluxo em 14/12/2026: planilha antiga com a coluna importa sem erro, ignorando-a.
        'publicacao' => ['publicacao'],
    ];

    // Na planilha de TCC, a coluna Finalidade vazia vira TCC; com o nome "Categoria" (ou sem a coluna), vazio fica sem finalidade
    // (a categoria diz quem pediu o projeto, não que ele é de TCC).
    public static function vazioViraTcc(string $tituloDaFinalidade): bool
    {
        return preg_replace('/[^a-z0-9]/', '', self::normalizar($tituloDaFinalidade)) !== 'categoria';
    }

    // Sem semestre = modelo de importação (o semestre é o do quadro aberto). O Hash vai depois das Matrículas.
    public static function cabecalho(bool $comSemestre = true, bool $comMatriculas = false, bool $comHash = false): array
    {
        return [...($comSemestre ? ['Semestre'] : []), ...array_values(self::CAMPOS), ...($comMatriculas ? [self::MATRICULAS] : []),
            ...($comHash ? [self::HASH] : []), 'Status'];
    }

    // Uma linha da planilha para o projeto.
    public static function linha(Projeto $projeto, bool $comSemestre = true, bool $comMatriculas = false, bool $comHash = false): array
    {
        return [
            ...($comSemestre ? [(string) $projeto->quadro?->semestre] : []),
            $projeto->nome,
            $projeto->nome_app,
            $projeto->devs_texto,
            $projeto->professores_texto,
            $projeto->aluno_solicitante,
            $projeto->curso_setor_solicitante,
            $projeto->orientador,
            ...($comMatriculas ? [$projeto->logins_texto] : []),
            ...($comHash ? [$projeto->hash] : []),
            $projeto->rotuloStatus(),
        ];
    }

    // Campo (ou "etapa:<nome>") que um título de coluna representa; null se não reconhecido.
    public static function campoDoTitulo(?string $titulo): ?string
    {
        $chave = preg_replace('/[^a-z0-9]/', '', self::normalizar($titulo));
        foreach (self::SINONIMOS as $campo => $grafias) {
            if (in_array($chave, $grafias, true)) {
                return $campo;
            }
        }
        // Pela chave (planilhas antigas: "Design") ou pelo rótulo atual ("Prototipagem").
        foreach (Etapa::NOMES as $nome) {
            if ($chave === $nome || $chave === preg_replace('/[^a-z0-9]/', '', self::normalizar(Etapa::ROTULOS_NOME[$nome]))) {
                return "etapa:{$nome}";
            }
        }

        return null;
    }

    // O que o sistema faz com a coluna, para a prévia ("Título" → "Projeto"); null se ela não é importada
    // (Semestre e afins vêm do arquivo exportado). Na planilha de TCC o Aluno é dev.
    public static function rotuloDoCampo(string $campo, bool $modeloTcc = false): ?string
    {
        if (str_starts_with($campo, 'etapa:')) {
            return 'Etapa '.Etapa::ROTULOS_NOME[substr($campo, 6)];
        }

        return match (true) {
            $campo === 'tipo' => 'Tipo (artigos ficam de fora)',
            $modeloTcc && $campo === 'aluno_solicitante' => 'Dev(s)',
            $campo === 'finalidade_outro' => null,
            default => self::ROTULOS[$campo] ?? null,
        };
    }

    // Minúsculas, sem acento e com espaços simples (para comparar textos digitados à mão).
    public static function normalizar(?string $texto): string
    {
        $semAcento = preg_replace('/\p{Mn}/u', '', Normalizer::normalize(trim((string) $texto), Normalizer::FORM_D));

        return preg_replace('/\s+/', ' ', mb_strtolower(str_replace(['-', '_'], ' ', $semAcento)));
    }

    // "Busca: “ia”. Status: Concluído" — os filtros da tela, para o aviso antes de exportar, o PDF e
    // a linha de resumo da planilha (o mesmo texto nos três). Vazio = sem filtro.
    public static function descreverFiltros(array $filtros): string
    {
        $partes = [];
        if (filled($filtros['q'] ?? null)) {
            $partes[] = "Busca: “{$filtros['q']}”";
        }
        if (in_array($filtros['status'] ?? null, Projeto::STATUS, true)) {
            $partes[] = 'Status: '.Projeto::rotuloDoStatus($filtros['status']);
        } elseif (($filtros['status'] ?? null) === Projeto::FILTRO_SEM_HASH) {
            $partes[] = 'Status: '.Projeto::ROTULO_FILTRO_SEM_HASH;
        }
        $finalidades = array_intersect(explode(',', (string) ($filtros['finalidade'] ?? '')), [...Projeto::FINALIDADES, Projeto::FILTRO_SEM_FINALIDADE]);
        if ($finalidades !== []) {
            $partes[] = 'Finalidade: '.implode(', ', array_map(fn ($chave) => Projeto::ROTULOS_FINALIDADE[$chave] ?? 'Não informada', $finalidades));
        }

        return implode('. ', $partes);
    }

    // Começos de texto que o Excel/LibreOffice podem ler como fórmula num CSV.
    private const INICIOS_DE_FORMULA = "\t\r=+-@";

    // CSV: evita que o Excel trate o texto como fórmula (tab, \r, =, +, -, @ no início) pondo um apóstrofo na
    // frente. O .xlsx não usa: lá o texto vai como célula de texto (ExportadorProjetos), que nunca é fórmula.
    public static function semFormula(?string $valor): ?string
    {
        return $valor !== null && $valor !== '' && str_contains(self::INICIOS_DE_FORMULA, $valor[0]) ? "'{$valor}" : $valor;
    }

    // Na importação, desfaz o semFormula(): tira o apóstrofo que vem antes de um começo de fórmula, para a
    // planilha exportada (CSV, ou .xlsx antigo, que também levava o apóstrofo) voltar sem duplicar projeto.
    public static function comoEscrito(string $valor): string
    {
        return strlen($valor) > 1 && $valor[0] === "'" && str_contains(self::INICIOS_DE_FORMULA, $valor[1]) ? substr($valor, 1) : $valor;
    }
}
