<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Etapa extends Model
{
    public const ROTULOS_NOME = [
        'requisitos' => 'Requisitos',
        'design' => 'Prototipagem', // chave antiga "design"; rótulo trocado a pedido em 08/10/2026
        'desenvolvimento' => 'Desenvolvimento',
        'validacao' => 'Validação',
    ];

    // A etapa Publicação saiu em 14/12/2026: a Validação é a última, e concluí-la conclui o projeto.
    public const NOMES = ['requisitos', 'design', 'desenvolvimento', 'validacao'];

    // Destino de um projeto no fluxo: uma etapa ou "concluido" (todas concluídas).
    public static function destinoValido(string $destino): bool
    {
        return $destino === 'concluido' || in_array($destino, self::NOMES, true);
    }

    // Etapas que criar um projeto já no destino muda (ele nasce com todas pendentes): na primeira etapa, nenhuma
    // (fica "Não iniciado"); numa adiantada, as anteriores (concluídas) e ela (em andamento); "concluido", todas.
    public static function alteradasAoCriarEm(string $destino): array
    {
        return array_keys(self::mudancasAoCriarEm($destino));
    }

    // As mesmas, com a troca de cada uma ([etapa => ['pendente', estado novo]]), para conferir a permissão.
    public static function mudancasAoCriarEm(string $destino): array
    {
        if (! self::destinoValido($destino) || $destino === self::NOMES[0]) {
            return [];
        }

        $mudancas = [];
        foreach (self::NOMES as $nome) {
            $mudancas[$nome] = ['pendente', $nome === $destino ? 'em_andamento' : 'concluida'];
            if ($nome === $destino) {
                break;
            }
        }

        return $mudancas;
    }

    public const ROTULOS_ESTADO = [
        'pendente' => 'Pendente',
        'em_andamento' => 'Em andamento',
        'em_revisao' => 'Em revisão',
        'concluida' => 'Concluída',
    ];

    public const ESTADOS = ['pendente', 'em_andamento', 'em_revisao', 'concluida'];

    protected $table = 'etapas';

    // Só o estado muda pela aplicação; nome e projeto são fixos desde a criação.
    protected $fillable = ['estado'];

    protected static function booted(): void
    {
        static::updated(function (Etapa $etapa) {
            if ($etapa->wasChanged('estado')) {
                $etapa->projeto->recalcularStatus();
            }
        });
    }

    // Troca o estado, mantendo a ordem das etapas coerente (como arrastar o cartão no kanban):
    // - em andamento, em revisão ou concluída: as anteriores que não estavam concluídas ficam concluídas;
    // - em andamento ou em revisão: as seguintes que estavam concluídas reabrem (em andamento);
    // - pendente: só a própria etapa muda.
    // Um só recálculo do status do projeto no fim.
    public function mudarPara(string $estado): void
    {
        DB::transaction(function () use ($estado) {
            $this->etapasAoMudar($estado)->reject(fn (Etapa $etapa) => $etapa->is($this))->each->saveQuietly();
            $this->estado = $estado;
            $this->saveQuietly();
            $this->projeto->recalcularStatus();
        });
    }

    // Nomes das etapas que mudarPara($estado) mudaria (ela mesma inclusa), na ordem do fluxo, para conferir a permissão antes.
    public function etapasAlteradasAoMudar(string $estado): array
    {
        return array_keys($this->mudancasAoMudar($estado));
    }

    // As mesmas, com a troca de cada uma ([etapa => [estado de antes, estado novo]]).
    public function mudancasAoMudar(string $estado): array
    {
        return $this->etapasAoMudar($estado)
            ->mapWithKeys(fn (Etapa $etapa) => [$etapa->nome => [$etapa->getOriginal('estado'), $etapa->estado]])->all();
    }

    // Etapas do projeto que mudam com mudarPara($estado), já com o estado novo (ainda não salvo).
    private function etapasAoMudar(string $estado): Collection
    {
        $posicao = array_search($this->nome, self::NOMES, true);

        return static::where('projeto_id', $this->projeto_id)->get()
            ->sortBy(fn (Etapa $etapa) => array_search($etapa->nome, self::NOMES, true))
            ->each(function (Etapa $etapa) use ($estado, $posicao) {
                $indice = array_search($etapa->nome, self::NOMES, true);
                $etapa->estado = match (true) {
                    $indice === $posicao => $estado,
                    $estado === 'pendente' => $etapa->estado,
                    $indice < $posicao => 'concluida',
                    $estado !== 'concluida' && $etapa->estado === 'concluida' => 'em_andamento',
                    default => $etapa->estado,
                };
            })
            ->filter->isDirty('estado')->values();
    }

    // "Você não tem permissão para mexer na etapa X" / "nas etapas X, Y e Z" (sem ponto final: quem chama completa).
    public static function semPermissaoPara(array $nomes): string
    {
        $rotulos = array_map(fn (string $nome) => self::ROTULOS_NOME[$nome], array_values($nomes));
        if (count($rotulos) === 1) {
            return "Você não tem permissão para mexer na etapa {$rotulos[0]}";
        }
        $ultima = array_pop($rotulos);

        return 'Você não tem permissão para mexer nas etapas '.implode(', ', $rotulos)." e {$ultima}";
    }

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }

    // Etapas coerentes com o status de um projeto que ainda não tinha etapas (projeto novo, dados de exemplo).
    public static function estadosIniciais(?string $statusProjeto): array
    {
        return match ($statusProjeto) {
            'concluido' => array_fill_keys(self::NOMES, 'concluida'),
            'em_andamento' => ['requisitos' => 'em_andamento'] + array_fill_keys(self::NOMES, 'pendente'),
            default => array_fill_keys(self::NOMES, 'pendente'),
        };
    }

    public function rotuloNome(): string
    {
        return self::ROTULOS_NOME[$this->nome] ?? (string) $this->nome;
    }

    public function rotuloEstado(): string
    {
        return self::ROTULOS_ESTADO[$this->estado] ?? (string) $this->estado;
    }

    public function concluida(): bool
    {
        return $this->estado === 'concluida';
    }

    // Criada e nunca mexida: created_at == updated_at (o card esconde o "atualizado em").
    public function alterada(): bool
    {
        return $this->created_at !== null && $this->updated_at !== null && $this->updated_at->gt($this->created_at);
    }
}
