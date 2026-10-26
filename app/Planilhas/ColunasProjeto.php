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
    // (sem Contato). A última coluna é o Status (quadro) ou a Etapa do registro.
    public const CAMPOS = [
        'nome' => 'Projeto',
        'devs_texto' => 'Dev(s)',
        'professor_cliente' => 'Professor(a)',
        'aluno_solicitante' => 'Aluno solicitante',
        'curso_setor_solicitante' => 'Curso',
        'orientador' => 'Orientador',
    ];

    // Rótulos das mensagens de erro da importação (inclui os campos que a planilha ainda pode trazer).
    public const ROTULOS = [
        ...self::CAMPOS,
        'finalidade' => 'Finalidade',
        'finalidade_outro' => 'Finalidade',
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
        // Modelo "TCC" do setor: Projeto ou Artigo.
        'tipo' => ['tipo'],
        'transferido_de' => ['transferidode', 'semestredeorigem', 'origem'],
        // Exportação do registro: reconhecida para não virar "coluna ignorada", mas não é importada.
        'etapa_registro' => ['etapadoregistro', 'etapaderegistro'],
    ];

    // Sem semestre = modelo de importação (o semestre é o do quadro aberto).
    public static function cabecalho(bool $comSemestre = true, string $ultima = 'Status'): array
    {
        return [...($comSemestre ? ['Semestre'] : []), ...array_values(self::CAMPOS), $ultima];
    }

    // Uma linha da planilha para o projeto; no registro, a última coluna é a etapa do registro.
    public static function linha(Projeto $projeto, bool $comSemestre = true, bool $registro = false): array
    {
        return [
            ...($comSemestre ? [(string) $projeto->quadro?->semestre] : []),
            $projeto->nome,
            $projeto->devs_texto,
            $projeto->professor_cliente,
            $projeto->aluno_solicitante,
            $projeto->curso_setor_solicitante,
            $projeto->orientador,
            $registro ? $projeto->rotuloEtapaRegistro() : $projeto->rotuloStatus(),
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
        }
        $finalidades = array_intersect(explode(',', (string) ($filtros['finalidade'] ?? '')), [...Projeto::FINALIDADES, Projeto::FILTRO_SEM_FINALIDADE]);
        if ($finalidades !== []) {
            $partes[] = 'Finalidade: '.implode(', ', array_map(fn ($chave) => Projeto::ROTULOS_FINALIDADE[$chave] ?? 'Não informada', $finalidades));
        }
        if (isset(Projeto::ROTULOS_ETAPA_REGISTRO[$filtros['etapa'] ?? ''])) {
            $partes[] = 'Etapa: '.Projeto::ROTULOS_ETAPA_REGISTRO[$filtros['etapa']];
        }

        return implode('. ', $partes);
    }

    // Evita que o Excel trate o texto como fórmula (=, +, -, @ no início).
    public static function semFormula(?string $valor): ?string
    {
        return $valor !== null && $valor !== '' && str_contains('=+-@', $valor[0]) ? "'{$valor}" : $valor;
    }
}
