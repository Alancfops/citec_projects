<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Support\SsoCesmac;
use App\Support\SsoCesmacFalhou;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

// Login acadêmico (SSO da CESMAC, 10/11/2026): a entrada das contas acadêmicas; as externas (parcerias e a
// CITEC) entram com email e senha. Só entra quem já tem conta cadastrada pela CITEC (achada pelo login_cesmac). Os avisos vão para a tela de login
// na chave "aviso" da sessão; o detalhe técnico de cada falha fica no log.
class LoginCesmacController extends Controller
{
    private const INDISPONIVEL = 'O login com a conta CESMAC ainda não está disponível. Tente de novo mais tarde.';

    private const FALHOU = 'Não conseguimos entrar com a conta CESMAC agora. Tente de novo em alguns minutos.';

    private const SEM_ACESSO = 'Sua conta CESMAC ainda não tem acesso ao gerenciador. Peça à equipe CITEC.';

    private const DESATIVADA = 'Sua conta está desativada. Fale com a equipe CITEC.';

    public function redirecionar(Request $request, SsoCesmac $sso): RedirectResponse
    {
        if (! SsoCesmac::configurado()) {
            return $this->voltarAoLogin(self::INDISPONIVEL);
        }

        $estado = Str::random(40);
        $verificador = SsoCesmac::novoVerificador();
        $request->session()->put([
            SsoCesmac::SESSAO_ESTADO => $estado, SsoCesmac::SESSAO_VERIFICADOR => $verificador,
            SsoCesmac::SESSAO_LEMBRAR => $request->boolean('lembrar'),
        ]);

        return redirect()->away($sso->urlDeAutorizacao($estado, $verificador));
    }

    public function retorno(Request $request, SsoCesmac $sso): RedirectResponse
    {
        if (! SsoCesmac::configurado()) {
            return $this->voltarAoLogin(self::INDISPONIVEL);
        }

        // State e verifier valem uma vez só e precisam ser os desta sessão (senão alguém poderia logar a pessoa
        // na conta dele, ou trocar um código que não é dele).
        $esperado = $request->session()->pull(SsoCesmac::SESSAO_ESTADO);
        $verificador = $request->session()->pull(SsoCesmac::SESSAO_VERIFICADOR);
        $lembrar = (bool) $request->session()->pull(SsoCesmac::SESSAO_LEMBRAR, false);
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
        if (! is_string($verificador) || $verificador === '') {
            return $this->falhou('SSO CESMAC: code_verifier ausente na sessão');
        }
        if (! is_string($codigo) || $codigo === '') {
            return $this->falhou('SSO CESMAC: retorno sem "code"');
        }

        try {
            $logins = $sso->loginsDoCodigo($codigo, $verificador);
        } catch (SsoCesmacFalhou $erro) {
            return $this->falhou('SSO CESMAC: '.$erro->getMessage());
        }

        $usuario = Usuario::porAlgumLoginCesmac($logins);
        if (! $usuario) {
            Log::info('SSO CESMAC: login sem conta no gerenciador', ['logins' => array_map(Usuario::normalizarLoginCesmac(...), $logins)]);

            return $this->voltarAoLogin(self::SEM_ACESSO);
        }
        if (! $usuario->ativo) {
            return $this->voltarAoLogin(self::DESATIVADA);
        }

        SsoCesmac::abrirSessao($usuario, $request, $lembrar);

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
