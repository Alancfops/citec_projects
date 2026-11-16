<?php

namespace App\Http\Middleware;

use App\Support\SsoCesmac;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Depois do "auth": conta desativada sai do sistema na hora; quem ainda está com a senha temporária só
// passa para a tela de criar a própria senha (menos quem entrou pela conta CESMAC). Também vale nas ações
// do Livewire (persistente).
class VerificarConta
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario && ! $usuario->ativo) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('aviso', 'Sua conta está desativada. Fale com a equipe CITEC.');
        }

        // Só as contas externas usam senha aqui; quem entrou pelo login acadêmico (ou pelo "Entrar como" local) não precisa criá-la.
        if ($usuario?->precisaTrocarSenha() && ! $request->session()->get(SsoCesmac::SESSAO_LOGIN)) {
            return redirect()->route('senha.trocar');
        }

        return $next($request);
    }
}
