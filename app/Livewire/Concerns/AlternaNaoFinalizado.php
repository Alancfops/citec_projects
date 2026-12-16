<?php

namespace App\Livewire\Concerns;

use App\Models\Projeto;

// Botão "Marcar como não finalizado" / "Retomar projeto" (painel do quadro e página do projeto).
trait AlternaNaoFinalizado
{
    private const ROTULOS_CAMPO = [
        'nome' => 'Nome do projeto',
        'professor_cliente' => 'Professor / Cliente',
        'aluno_solicitante' => 'Aluno solicitante',
        'curso_setor_solicitante' => 'Curso / Setor',
        'finalidade' => 'Finalidade',
        'finalidade_outro' => 'Qual finalidade?',
        'orientador' => 'Orientador',
    ];

    // Grava o projeto inteiro: com outro campo inválido (dado antigo), mostra o erro e não muda o status.
    protected function alternarNaoFinalizadoDe(Projeto $projeto): void
    {
        $erros = $projeto->errosDeValidacao();
        if ($erros !== []) {
            $mensagens = collect($erros)->map(fn (array $lista, string $campo) => (self::ROTULOS_CAMPO[$campo] ?? $campo).' '.$lista[0]);
            $this->addError('status', 'Corrija o projeto antes: '.$mensagens->implode('; ').'.');

            return;
        }

        $projeto->definirNaoFinalizado(! $projeto->naoFinalizado());
        $projeto->save();
        $this->dispatch('status-alterado'); // partes da janela que dependem do status (ex.: HashProjeto)
    }
}
