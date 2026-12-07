<?php

namespace App\Http\Resources;

use App\Models\FotoHub;
use App\Models\Projeto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Um aplicativo do Hub (o site público): o projeto com registroSoftware, quadro e fotosHub carregados.
 *
 * @mixin Projeto
 */
class AplicativoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $logo = $this->fotosHub->first(fn (FotoHub $foto) => $foto->logo);

        return [
            'id' => $this->id,
            'nome' => $this->nomeNoHub(),
            'formacao' => $this->formacaoNoHub(),
            'curso' => $this->curso_setor_solicitante,
            'professor' => $this->professor_cliente,
            // A aluna/o aluno que pediu o projeto: o usuário autorizou mostrar no Hub (17/11/2026).
            'aluno' => $this->aluno_solicitante,
            'desenvolvedores' => $this->devs_responsaveis,
            'ano_publicacao' => $this->anoNoHub(),
            'sobre' => $this->registroSoftware?->resumo,
            'logo' => $logo ? self::urlDaFoto($logo) : null,
            'galeria' => $this->fotosHub->reject(fn (FotoHub $foto) => $foto->logo)->map(self::urlDaFoto(...))->values()->all(),
        ];
    }

    private static function urlDaFoto(FotoHub $foto): string
    {
        return route('api.aplicativos.foto', $foto);
    }
}
