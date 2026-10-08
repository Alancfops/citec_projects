<?php

namespace App\Planilhas;

use App\Models\Etapa;
use App\Models\Projeto;
use Normalizer;

// As colunas da planilha de projetos: a mesma ordem na exportação, no modelo de importação e na leitura
// (que aceita outras grafias e ordens do cabeçalho).
class ColunasProjeto
{
    // Campo => rótulo, na ordem da planilha (sem as etapas, que vêm no fim).
    public const CAMPOS = [
        'nome' => 'Nome do projeto',
        'professor_cliente' => 'Professor/Cliente',
        'aluno_solicitante' => 'Aluno solicitante',
        'devs_texto' => 'Dev(s)',
        'curso_setor_solicitante' => 'Curso/setor',
        'finalidade' => 'Finalidade',
        'orientador' => 'Orientador',
        'observacao' => 'Observação',
        'status' => 'Status',
    ];

    // Grafias aceitas no cabeçalho (já normalizadas: minúsculas, sem acento, só letras e números).
    private const SINONIMOS = [
        'nome' => ['nome', 'nomedoprojeto', 'projeto', 'nomeprojeto', 'titulo'],
        'professor_cliente' => ['professorcliente', 'professor', 'cliente', 'professoracliente', 'professora', 'professorresponsavel', 'professoraresponsavel', 'responsavel'],
        'aluno_solicitante' => ['alunosolicitante', 'aluno', 'alunoa', 'solicitante'],
        'devs_texto' => ['devs', 'dev', 'desenvolvedor', 'desenvolvedores', 'devsresponsaveis', 'devresponsavel'],
        'curso_setor_solicitante' => ['cursosetor', 'curso', 'setor', 'cursosetorsolicitante', 'setorsolicitante'],
        'finalidade' => ['finalidade'],
        'orientador' => ['orientador', 'orientadora', 'orientacao'],
        'observacao' => ['observacao', 'observacoes', 'obs', 'observacoesgerais', 'comentario', 'comentarios', 'nota', 'notas', 'anotacoes'],
        'status' => ['status', 'situacao'],
        'semestre' => ['semestre'],
        'transferido_de' => ['transferidode', 'semestredeorigem', 'origem'],
    ];

    // Sem semestre = modelo de importação (o semestre é o do quadro aberto, e a origem não se importa).
    public static function cabecalho(bool $comSemestre = true): array
    {
        return [...($comSemestre ? ['Semestre'] : []), ...array_values(self::CAMPOS), ...array_values(Etapa::ROTULOS_NOME),
            ...($comSemestre ? ['Transferido de'] : [])];
    }

    // Uma linha da planilha para o projeto (com as etapas já carregadas).
    public static function linha(Projeto $projeto, bool $comSemestre = true): array
    {
        $estados = $projeto->etapas->mapWithKeys(fn (Etapa $etapa) => [$etapa->nome => $etapa->rotuloEstado()]);

        return [
            ...($comSemestre ? [(string) $projeto->quadro?->semestre] : []),
            $projeto->nome,
            $projeto->professor_cliente,
            $projeto->aluno_solicitante,
            $projeto->devs_texto,
            $projeto->curso_setor_solicitante,
            $projeto->rotuloFinalidade(),
            $projeto->orientador,
            $projeto->observacao,
            $projeto->rotuloStatus(),
            ...array_map(fn ($nome) => $estados[$nome] ?? '', Etapa::NOMES),
            ...($comSemestre ? [(string) $projeto->quadroOrigem?->semestre] : []),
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

    // Minúsculas, sem acento e com espaços simples (para comparar textos digitados à mão).
    public static function normalizar(?string $texto): string
    {
        $semAcento = preg_replace('/\p{Mn}/u', '', Normalizer::normalize(trim((string) $texto), Normalizer::FORM_D));

        return preg_replace('/\s+/', ' ', mb_strtolower(str_replace(['-', '_'], ' ', $semAcento)));
    }

    // Evita que o Excel trate o texto como fórmula (=, +, -, @ no início).
    public static function semFormula(?string $valor): ?string
    {
        return $valor !== null && $valor !== '' && str_contains('=+-@', $valor[0]) ? "'{$valor}" : $valor;
    }
}
