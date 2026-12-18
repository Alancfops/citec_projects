<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Confirmação da professora cliente no projeto (Projeto::confirmarPeloCliente): definitiva para ela, só a
// CITEC desfaz. O banco garante uma de cada tipo por projeto. Validar o protótipo passa o projeto que ainda não
// chegou lá para Desenvolvimento (desfazer não volta as etapas).
class ConfirmacaoCliente extends Model
{
    protected $table = 'confirmacoes_cliente';

    // Tipo => [selo, botão do cliente, recado que fica no projeto, pergunta antes de confirmar].
    public const TIPOS = [
        'prototipo' => [
            'selo' => 'Protótipo validado',
            'botao' => 'Validei o protótipo',
            'recado' => 'Validei o protótipo.',
            'pergunta' => 'Você confirma que validou o protótipo deste projeto? Se ele ainda não estiver em Desenvolvimento, passa para Desenvolvimento.',
        ],
        'apresentacao' => [
            'selo' => 'Liberado para apresentação',
            'botao' => 'Liberar para apresentação',
            'recado' => 'Liberei o projeto para apresentação.',
            'pergunta' => 'Você libera este projeto para ser apresentado?',
        ],
    ];

    // Completa o recado da validação do protótipo quando ela leva o projeto para Desenvolvimento.
    public const RECADO_PASSOU_PARA_DESENVOLVIMENTO = 'O projeto passou para Desenvolvimento.';

    protected $fillable = ['tipo', 'autor'];

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }

    public function selo(): string
    {
        return self::TIPOS[$this->tipo]['selo'];
    }
}
