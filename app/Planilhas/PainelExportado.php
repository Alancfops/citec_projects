<?php

namespace App\Planilhas;

use App\Support\NumerosDoPainel;
use Illuminate\Support\Carbon;

// O Painel de dados pronto para exportar: os números de NumerosDoPainel (sem recalcular nada) organizados em
// blocos com os rótulos da tela, para o Excel (uma aba por bloco) e para o PDF (uma tabela/barra por bloco).
class PainelExportado
{
    public function __construct(
        public readonly array $numeros,
        public readonly ?string $semestre,
        public readonly Carbon $geradoEm,
    ) {}

    // Mesmo filtro da tela (?semestre=<id do quadro>; vazio ou inexistente = todos).
    public static function doFiltro(mixed $semestre, Carbon $geradoEm): self
    {
        $painel = NumerosDoPainel::doFiltro($semestre);

        return new self($painel->todos(), $painel->quadro?->semestre, $geradoEm);
    }

    public function filtro(): string
    {
        return $this->semestre === null ? 'Todos os semestres' : "Semestre {$this->semestre}";
    }

    public function nomeArquivo(string $extensao): string
    {
        return ($this->semestre === null ? 'painel-dados' : "painel-dados-{$this->semestre}").".{$extensao}";
    }

    // Cada bloco: chave, titulo (o da tela), aba (nome curto da aba do Excel), colunas (cabeçalho) e linhas com
    // chave (status/finalidade, para a cor; null nos outros), rotulo, valores e fracoes (valor ÷ maior valor do
    // bloco, de 0 a 1, para desenhar a barra).
    public function blocos(): array
    {
        $numeros = $this->numeros;
        $linha = fn (string $rotulo, array $valores, ?string $chave = null) => compact('chave', 'rotulo', 'valores');

        return array_map(self::comFracoes(...), [
            ['chave' => 'status', 'titulo' => 'Situação dos projetos', 'aba' => 'Situação', 'colunas' => ['Situação', 'Projetos'],
                'linhas' => array_map(fn ($status) => $linha($status['rotulo'], [$status['total']], $status['chave']), $numeros['status'])],
            ['chave' => 'areas', 'titulo' => 'Projetos por área solicitante', 'aba' => 'Áreas', 'colunas' => ['Área solicitante', 'Projetos'],
                'linhas' => array_map(fn ($area) => $linha($area['rotulo'], [$area['total']]), $numeros['areas'])],
            ['chave' => 'semestres', 'titulo' => 'Projetos por semestre', 'aba' => 'Projetos por semestre', 'colunas' => ['Semestre', 'Projetos', 'Concluídos'],
                'linhas' => array_map(fn ($semestre) => $linha($semestre['semestre'], [$semestre['total'], $semestre['concluidos']]), $numeros['porSemestre'])],
            ['chave' => 'finalidades', 'titulo' => 'Finalidade', 'aba' => 'Finalidade', 'colunas' => ['Finalidade', 'Projetos'],
                'linhas' => array_map(fn ($finalidade) => $linha($finalidade['rotulo'], [$finalidade['total']], $finalidade['chave']), $numeros['finalidades'])],
            ['chave' => 'taxa', 'titulo' => 'Taxa de conclusão por semestre', 'aba' => 'Taxa de conclusão', 'colunas' => ['Semestre', 'Taxa de conclusão (%)'],
                'linhas' => array_map(fn ($taxa) => $linha($taxa['semestre'], [$taxa['percentual']]), $numeros['taxaConclusao'])],
        ]);
    }

    /** @return array<string, list<list<int|string>>> nome da aba => linhas (a primeira é o cabeçalho) */
    public function abasXlsx(): array
    {
        $abas = ['Resumo' => [
            ['Indicador', 'Valor'],
            ['Projetos', $this->numeros['total']],
            ['Concluídos', $this->numeros['concluidos']],
            ['Concluídos (% do total)', $this->numeros['percentualConcluidos']],
            ['Semestres', $this->numeros['semestres']],
            ['Filtro', $this->filtro()],
            ['Gerado em', $this->geradoEm->format('d/m/Y H:i')],
        ]];
        foreach ($this->blocos() as $bloco) {
            $abas[$bloco['aba']] = [$bloco['colunas'], ...array_map(fn ($linha) => [$linha['rotulo'], ...$linha['valores']], $bloco['linhas'])];
        }
        if ($this->numeros['notaTaxa'] !== null) {
            $abas['Taxa de conclusão'][] = [$this->numeros['notaTaxa']];
        }

        return $abas;
    }

    // Variáveis da view exportacao.painel-pdf.
    public function dadosPdf(): array
    {
        return [
            'titulo' => 'Painel de dados',
            'resumo' => "{$this->filtro()} · Gerado em {$this->geradoEm->format('d/m/Y \à\s H:i')}",
            'filtro' => $this->filtro(),
            'geradoEm' => $this->geradoEm,
            'numeros' => $this->numeros,
            'blocos' => $this->blocos(),
            'notaTaxa' => $this->numeros['notaTaxa'],
        ];
    }

    private static function comFracoes(array $bloco): array
    {
        $maior = max([0, ...array_merge(...array_column($bloco['linhas'], 'valores'))]);
        $bloco['linhas'] = array_map(fn (array $linha) => [...$linha,
            'fracoes' => array_map(fn (int $valor) => $maior > 0 ? (float) $valor / $maior : 0.0, $linha['valores'])], $bloco['linhas']);

        return $bloco;
    }
}
