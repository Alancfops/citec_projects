<?php

namespace App\Support;

// Classes Tailwind de status e estado. Cores indicadoras (tipo semáforo): azul para o que está em
// andamento, verde (emerald) para o concluído, como nas telas de referência do Lovable (ver
// .claude/skills/frontend-citec).
class Cores
{
    public const STATUS = [
        'nao_iniciado' => 'bg-slate-100 border-slate-200 text-slate-600',
        'em_andamento' => 'bg-primary-50 border-primary-200 text-primary-700',
        'concluido' => 'bg-emerald-50 border-emerald-200 text-emerald-700',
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
        'pendente' => 'bg-slate-300',
        'em_andamento' => 'bg-primary',
        'em_revisao' => 'bg-accent',
        'concluida' => 'bg-emerald-700',
    ];

    // Marcadores numerados da linha do tempo (texto AA sobre a cor; concluída mostra só o ✓, gráfico ≥ 3:1).
    public const MARCADOR = [
        'pendente' => 'bg-slate-200 text-slate-700',
        'em_andamento' => 'bg-primary text-white',
        'em_revisao' => 'bg-accent text-accent-900',
        'concluida' => 'bg-emerald-600 text-white',
    ];

    // Etapa do registro de software: a primeira como "não iniciado", as do meio em andamento, registrado em verde.
    public static function etapaRegistro(string $etapa): string
    {
        return match ($etapa) {
            'envio_documentacao' => self::STATUS['nao_iniciado'],
            'registrado' => self::STATUS['concluido'],
            default => self::STATUS['em_andamento'],
        };
    }

    // Etiqueta dos perfis de acesso (prévia de usuários e permissões): as mesmas famílias dos status.
    public const ETIQUETA = [
        'azul' => self::STATUS['em_andamento'],
        'verde' => self::STATUS['concluido'],
        'laranja' => self::STATUS['nao_finalizado'],
        'amarelo' => self::ESTADO['em_revisao'],
        'roxo' => 'bg-violet-50 border-violet-200 text-violet-700',
        'cinza' => self::STATUS['nao_iniciado'],
    ];

    // Bolinha da cor na escolha da etiqueta.
    public const AMOSTRA = [
        'azul' => 'bg-primary',
        'verde' => 'bg-emerald-600',
        'laranja' => 'bg-orange-500',
        'amarelo' => 'bg-accent',
        'roxo' => 'bg-violet-500',
        'cinza' => 'bg-slate-400',
    ];

    public static function etiqueta(?string $cor): string
    {
        return self::ETIQUETA[$cor] ?? self::ETIQUETA['cinza'];
    }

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
