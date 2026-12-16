<?php

namespace App\Http\Controllers;

use App\Models\Anexo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnexoController extends Controller
{
    // Arquivo anexado, com o nome original: o PDF abre no navegador, os documentos e o .zip baixam. O nosniff
    // impede o navegador de tratar o arquivo como outra coisa (ex.: HTML) pelo conteúdo.
    public function show(Request $request, Anexo $anexo): StreamedResponse
    {
        abort_unless($anexo->ehArquivo() && Storage::disk(Anexo::DISCO)->exists($anexo->caminho), 404);
        abort_unless($anexo->podeSerAbertoPor($request->user()), 403);

        return Storage::disk(Anexo::DISCO)->response($anexo->caminho, $anexo->nome, ['X-Content-Type-Options' => 'nosniff'], $anexo->disposicao());
    }
}
