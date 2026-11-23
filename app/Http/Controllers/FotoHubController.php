<?php

namespace App\Http\Controllers;

use App\Models\FotoHub;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Miniaturas das fotos do Hub na janela do projeto, antes mesmo de o projeto aparecer no Hub.
class FotoHubController extends Controller
{
    public function show(Request $request, FotoHub $foto): StreamedResponse
    {
        abort_unless($foto->projeto->visivelPara($request->user()), 403);

        return AplicativoController::imagem($foto, 'private, max-age=0');
    }
}
