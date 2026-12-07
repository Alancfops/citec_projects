<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// O formulário de registro de software confirmado de um projeto (ver Projeto::aplicarFormularioRegistro).
class RegistroSoftware extends Model
{
    protected $table = 'registros_software';

    protected $fillable = ['nome_software', 'resumo', 'campo_atuacao', 'tipo_programa', 'data_criacao', 'data_publicacao',
        'linguagem', 'hash', 'versao_hash', 'autores'];

    protected function casts(): array
    {
        return ['autores' => 'array', 'data_criacao' => 'date', 'data_publicacao' => 'date'];
    }

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }

    public function anexo(): BelongsTo
    {
        return $this->belongsTo(Anexo::class);
    }
}
