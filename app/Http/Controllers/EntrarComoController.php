<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Support\SsoCesmac;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// "Entrar como" (10/11/2026): só no ambiente local, para testar o sistema com qualquer conta ativa sem
// passar pelo SSO (que não conhece a máquina de desenvolvimento). Entra como o SSO entraria. Em qualquer
// outro ambiente responde 404, como se a rota não existisse.
class EntrarComoController extends Controller
{
    public static function disponivel(): bool
    {
        return app()->environment('local');
    }

    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(self::disponivel(), 404);
        if ($request->user()) { // como o middleware "guest"
            return redirect()->route('raiz');
        }

        $id = filter_var($request->input('usuario'), FILTER_VALIDATE_INT); // "5.5" não vira a conta 5
        abort_if($id === false, 404);
        $usuario = Usuario::where('ativo', true)->findOrFail($id);

        SsoCesmac::abrirSessao($usuario, $request);

        return redirect()->intended(route('raiz'));
    }
}
