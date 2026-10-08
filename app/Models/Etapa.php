<?php

namespace App\Models;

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
        'publicacao' => 'Publicação',
    ];

    public const NOMES = ['requisitos', 'design', 'desenvolvimento', 'validacao', 'publicacao'];

    // Destino de um projeto no fluxo: uma etapa ou "concluido" (todas concluídas).
    public static function destinoValido(string $destino): bool
    {
        return $destino === 'concluido' || in_array($destino, self::NOMES, true);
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

    // Troca o estado. Etapa marcada "em andamento" reabre as seguintes que estavam concluídas (também
    // ficam em andamento): o que vem depois de uma etapa reaberta não pode continuar dado como pronto.
    public function mudarPara(string $estado): void
    {
        DB::transaction(function () use ($estado) {
            $this->update(['estado' => $estado]);
            if ($estado !== 'em_andamento') {
                return;
            }

            $seguintes = array_slice(self::NOMES, array_search($this->nome, self::NOMES, true) + 1);
            static::where('projeto_id', $this->projeto_id)->whereIn('nome', $seguintes)->where('estado', 'concluida')
                ->get()->each->update(['estado' => 'em_andamento']);
        });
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
