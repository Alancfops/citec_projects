<?php

namespace App\Http\Controllers;

use App\Models\Quadro;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class QuadroController extends Controller
{
    // Virada de semestre: só aceita o próximo da sequência (evita pular semestre e o duplo clique).
    public function store(Request $request): RedirectResponse
    {
        $esperado = Quadro::proximoSemestreSugerido();
        if ($request->input('semestre') !== $esperado) {
            return to_route('raiz')->with('alerta', "O próximo semestre é {$esperado}. Atualize a página e tente de novo.");
        }

        $quadro = Quadro::criarProximo($esperado);
        if ($quadro === null) {
            return to_route('raiz')->with('alerta', "Não foi possível criar o quadro {$esperado}: ele já existe.");
        }

        // Abre o quadro novo: ele só vira o vigente (a raiz) quando a data chegar ao semestre dele.
        return to_route('quadros.show', $quadro)->with('aviso', "Quadro {$quadro} criado. Os semestres anteriores continuam no histórico.");
    }
}
