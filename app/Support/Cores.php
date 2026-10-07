<?php

namespace App\Support;

// Classes Tailwind de status e estado. Cores indicadoras (tipo semáforo), como no Figma — exceção
// aprovada à paleta da marca (ver .claude/skills/frontend-citec).
class Cores
{
    public const STATUS = [
        'nao_iniciado' => 'bg-zinc-100 border-zinc-200 text-zinc-600',
        'em_andamento' => 'bg-secondary-50 border-secondary-200 text-secondary-800',
        'concluido' => 'bg-green-50 border-green-200 text-green-700',
        'nao_finalizado' => 'bg-orange-50 border-orange-100 text-orange-700',
    ];

    // Mesmas cores dos status equivalentes; "Em revisão" usa o amarelo da marca (contraste AA).
    public const ESTADO = [
        'pendente' => self::STATUS['nao_iniciado'],
        'em_andamento' => self::STATUS['em_andamento'],
        'em_revisao' => 'bg-accent-50 border-accent-200 text-accent-800',
        'concluida' => self::STATUS['concluido'],
    ];

    // Pontos do resumo: decorativos, o rótulo do estado sempre vem junto.
    public const PONTO = [
        'pendente' => 'bg-zinc-300',
        'em_andamento' => 'bg-secondary',
        'em_revisao' => 'bg-accent',
        'concluida' => 'bg-green-600',
    ];

    // Marcadores numerados da linha do tempo (texto AA sobre a cor; concluída mostra só o ✓, gráfico ≥ 3:1).
    public const MARCADOR = [
        'pendente' => 'bg-zinc-200 text-zinc-700',
        'em_andamento' => 'bg-secondary text-secondary-900',
        'em_revisao' => 'bg-accent text-accent-900',
        'concluida' => 'bg-green-600 text-white',
    ];

    public static function status(?string $status): string
    {
        return self::STATUS[$status] ?? self::STATUS['nao_iniciado'];
    }

    public static function estado(?string $estado): string
    {
        return self::ESTADO[$estado] ?? self::ESTADO['pendente'];
    }

    public static function ponto(?string $estado): string
    {
        return self::PONTO[$estado] ?? self::PONTO['pendente'];
    }

    public static function marcador(?string $estado): string
    {
        return self::MARCADOR[$estado] ?? self::MARCADOR['pendente'];
    }
}
