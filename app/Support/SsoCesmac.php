<?php

namespace App\Support;

use App\Models\Usuario;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use stdClass;

// "Entrar com a conta CESMAC": cliente do SSO da instituição (OAuth2 com código de autorização, cliente
// público, sem segredo, com PKCE S256 e state). O SSO devolve um access token JWT assinado em RS256; o login
// da pessoa (usuário ou matrícula) sai do "sub" desse token, depois de conferir a assinatura pelas chaves
// públicas (JWKS), o emissor ("iss"), o "aud" (este sistema) e a validade. Nenhum token é guardado: depois
// do login vale a sessão do Laravel.
class SsoCesmac
{
    // Na sessão: o "state" da ida ao SSO (proteção contra login forjado), o code_verifier do PKCE (só quem
    // começou o login consegue trocar o código) e a marca de quem entrou pelo SSO.
    public const SESSAO_ESTADO = 'sso_cesmac_estado';

    public const SESSAO_VERIFICADOR = 'sso_cesmac_verificador';

    public const SESSAO_LOGIN = 'login_cesmac';

    // Se a pessoa marcou "lembrar de mim" antes de ir ao SSO (vale uma vez, como o state).
    public const SESSAO_LEMBRAR = 'sso_cesmac_lembrar';

    private const CACHE_JWKS = 'sso_cesmac_jwks';

    private const SEGUNDOS_JWKS = 3600;

    private const SEGUNDOS_ESPERA = 10;

    private const FOLGA_RELOGIO = 60; // segundos de diferença aceitos entre o relógio daqui e o do SSO

    // Sem client_id (ainda não emitido) o botão não aparece e as rotas voltam para o login.
    public static function configurado(): bool
    {
        return filled(config('services.sso_cesmac.client_id'));
    }

    // Abre a sessão de quem entrou pelo SSO (ou pelo "Entrar como" local). A marca na sessão dispensa a
    // troca da senha temporária: essa pessoa não entra com senha daqui. $lembrar: "lembrar de mim" (cookie de
    // 30 dias, config/auth.php).
    public static function abrirSessao(Usuario $usuario, Request $request, bool $lembrar = false): void
    {
        Auth::login($usuario, $lembrar);
        $request->session()->regenerate();
        $request->session()->put(self::SESSAO_LOGIN, true);
        $usuario->registrarAcesso();
    }

    // PKCE (RFC 7636): verifier aleatório de 64 caracteres; o challenge é o SHA-256 dele em base64url sem "=".
    public static function novoVerificador(): string
    {
        return Str::random(64);
    }

    public static function desafio(string $verificador): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verificador, true)), '+/', '-_'), '=');
    }

    public function urlDeAutorizacao(string $estado, string $verificador): string
    {
        return $this->base().'/?'.http_build_query([
            'client_id' => $this->clientId(), 'redirect_uri' => $this->redirectUri(), 'state' => $estado,
            'code_challenge' => self::desafio($verificador), 'code_challenge_method' => 'S256',
        ]);
    }

    // Troca o código pelo token, confere o token e devolve os logins em que a conta pode estar, na ordem em
    // que valem: o "sub" (usuário, matrícula ou e-mail institucional, como veio) e depois o "email" do token, se
    // for @cesmac.edu.br e verificado pelo SSO. Os dois saem do token já conferido (nada do "user" solto).
    public function loginsDoCodigo(string $codigo, string $verificador): array
    {
        try {
            $claims = $this->verificar($this->trocarCodigo($codigo, $verificador));
        } catch (ConnectionException|RequestException|\UnexpectedValueException|\DomainException|\InvalidArgumentException $erro) {
            throw new SsoCesmacFalhou($erro::class.': '.$erro->getMessage(), previous: $erro);
        }

        $sub = $claims->sub ?? null;
        if (! is_string($sub) || trim($sub) === '') {
            throw new SsoCesmacFalhou('token sem "sub"');
        }

        // O preferred_username fica de fora: a pessoa pode conseguir editá-lo no SSO. O email só vale se o SSO
        // disser que o verificou ("email_verified" true, booleano): um email não verificado pode ser de qualquer um.
        $email = $claims->email ?? null;
        $verificado = ($claims->email_verified ?? null) === true;

        return $verificado && is_string($email) && Usuario::emailAcademico($email) ? [$sub, $email] : [$sub];
    }

    private function trocarCodigo(string $codigo, string $verificador): string
    {
        $token = Http::acceptJson()->asJson()->timeout(self::SEGUNDOS_ESPERA)
            ->post($this->base().'/api/oauth/token', [
                'grant_type' => 'authorization_code', 'code' => $codigo, 'code_verifier' => $verificador,
                'client_id' => $this->clientId(), 'redirect_uri' => $this->redirectUri(),
            ])->throw()->json('access_token');

        if (! is_string($token) || $token === '') {
            throw new SsoCesmacFalhou('resposta do token sem "access_token"');
        }

        return $token;
    }

    // Só RS256. O "user" que vem junto na resposta não é assinado, por isso é ignorado.
    private function verificar(string $token): stdClass
    {
        $chaves = $this->chaves();
        $kid = $this->kid($token);
        if ($kid !== null && ! isset($chaves[$kid])) { // o SSO trocou de chave: busca de novo, uma vez
            Cache::forget(self::CACHE_JWKS);
            $chaves = $this->chaves();
        }

        JWT::$timestamp = Carbon::now()->getTimestamp();
        JWT::$leeway = self::FOLGA_RELOGIO;
        try {
            $claims = JWT::decode($token, $chaves);
        } finally {
            JWT::$timestamp = null;
            JWT::$leeway = 0;
        }

        if (! isset($claims->exp)) {
            throw new SsoCesmacFalhou('token sem "exp"');
        }
        if (($claims->iss ?? null) !== $this->emissor()) {
            throw new SsoCesmacFalhou('token de outro "iss"');
        }
        if (! in_array($this->clientId(), (array) ($claims->aud ?? []), true)) {
            throw new SsoCesmacFalhou('token para outro "aud"');
        }

        return $claims;
    }

    /** @return array<string, Key> */
    private function chaves(): array
    {
        // Só guarda um JWKS que deu chaves (uma resposta estranha não trava o login até o cache vencer).
        $jwks = Cache::get(self::CACHE_JWKS);
        if ($jwks === null) {
            $jwks = (array) Http::acceptJson()->timeout(self::SEGUNDOS_ESPERA)->get($this->base().'/.well-known/jwks.json')->throw()->json();
            $chaves = $this->chavesRs256($jwks);
            Cache::put(self::CACHE_JWKS, $jwks, self::SEGUNDOS_JWKS);

            return $chaves;
        }

        return $this->chavesRs256($jwks);
    }

    /** @return array<string, Key> */
    private function chavesRs256(array $jwks): array
    {
        $chaves = array_filter(JWK::parseKeySet($jwks, 'RS256'), fn (Key $chave) => $chave->getAlgorithm() === 'RS256');
        if ($chaves === []) {
            throw new SsoCesmacFalhou('JWKS sem chave RS256');
        }

        return $chaves;
    }

    private function kid(string $token): ?string
    {
        $cabecalho = JWT::jsonDecode(JWT::urlsafeB64Decode(explode('.', $token)[0]));

        return is_object($cabecalho) && is_string($cabecalho->kid ?? null) ? $cabecalho->kid : null;
    }

    private function base(): string
    {
        return rtrim((string) config('services.sso_cesmac.base_url'), '/');
    }

    // O emissor dos tokens (o "issuer" da descoberta do SSO), configurado à parte da base.
    // O emissor dos tokens (o "issuer" da descoberta do SSO), que não é o mesmo endereço da base.
    private function emissor(): string
    {
        return rtrim((string) config('services.sso_cesmac.issuer'), '/');
    }

    private function clientId(): string
    {
        return (string) config('services.sso_cesmac.client_id');
    }

    // Sem endereço configurado, usa o desta rota (o SSO precisa ter o mesmo endereço cadastrado).
    private function redirectUri(): string
    {
        return (string) (config('services.sso_cesmac.redirect_uri') ?: route('login.cesmac.retorno'));
    }
}
