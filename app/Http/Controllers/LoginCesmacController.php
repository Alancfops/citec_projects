<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Support\SsoCesmac;
use App\Support\SsoCesmacFalhou;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

// "Entrar com a conta CESMAC" (10/11/2026): a entrada de todos, menos das contas da CITEC (email e senha). Só entra quem já tem conta
// cadastrada pela CITEC (achada pelo usuário CESMAC ou pela matrícula). Os avisos vão para a tela de login
// na chave "aviso" da sessão; o detalhe técnico de cada falha fica no log.
class LoginCesmacController extends Controller
{
    private const INDISPONIVEL = 'O login com a conta CESMAC ainda não está disponível. Entre com o seu email e senha.';

    private const FALHOU = 'Não conseguimos entrar com a conta CESMAC agora. Tente de novo em alguns minutos.';

    private const SEM_ACESSO = 'Sua conta CESMAC ainda não tem acesso ao gerenciador. Peça à equipe CITEC.';

    private const DESATIVADA = 'Sua conta está desativada. Fale com a equipe CITEC.';

    public function redirecionar(Request $request, SsoCesmac $sso): RedirectResponse
    {
        if (! SsoCesmac::configurado()) {
            return $this->voltarAoLogin(self::INDISPONIVEL);
        }

        $estado = Str::random(40);
        $request->session()->put(SsoCesmac::SESSAO_ESTADO, $estado);

        return redirect()->away($sso->urlDeAutorizacao($estado));
    }

    public function retorno(Request $request, SsoCesmac $sso): RedirectResponse
    {
        if (! SsoCesmac::configurado()) {
            return $this->voltarAoLogin(self::INDISPONIVEL);
        }

        // O state vale uma vez só e precisa ser o desta sessão (senão alguém poderia logar a pessoa na conta dele).
        $esperado = $request->session()->pull(SsoCesmac::SESSAO_ESTADO);
        $recebido = $request->query('state');
        $codigo = $request->query('code');

        if ($request->has('error')) {
            return $this->falhou('SSO CESMAC devolveu erro: '.$request->string('error')->limit(100));
        }
        if (! is_string($esperado) || ! is_string($recebido) || ! hash_equals($esperado, $recebido)) {
            // Só presença e nomes dos parâmetros (nunca os valores), para saber se o SSO não devolveu o state ou se a sessão se perdeu.
            return $this->falhou('SSO CESMAC: state ausente ou diferente do da sessão', [
                'state_no_retorno' => is_string($recebido), 'state_na_sessao' => is_string($esperado),
                'parametros' => array_keys($request->query()), 'host' => $request->getHost(),
            ]);
        }
        if (! is_string($codigo) || $codigo === '') {
            return $this->falhou('SSO CESMAC: retorno sem "code"');
        }

        try {
            $login = $sso->loginDoCodigo($codigo);
        } catch (SsoCesmacFalhou $erro) {
            return $this->falhou('SSO CESMAC: '.$erro->getMessage());
        }

        $usuario = Usuario::porLoginCesmac($login);
        if (! $usuario) {
            Log::info('SSO CESMAC: login sem conta no gerenciador', ['login' => Usuario::normalizarLoginCesmac($login)]);

            return $this->voltarAoLogin(self::SEM_ACESSO);
        }
        if (! $usuario->ativo) {
            return $this->voltarAoLogin(self::DESATIVADA);
        }

        SsoCesmac::abrirSessao($usuario, $request);

        return redirect()->intended(route('raiz'));
    }

    private function falhou(string $detalhe, array $contexto = []): RedirectResponse
    {
        Log::warning($detalhe, $contexto);

        return $this->voltarAoLogin(self::FALHOU);
    }

    private function voltarAoLogin(string $aviso): RedirectResponse
    {
        return redirect()->route('login')->with('aviso', $aviso);
    }
}
