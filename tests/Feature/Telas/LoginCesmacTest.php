<?php

namespace Tests\Feature\Telas;

use App\Livewire\Entrar;
use App\Models\Usuario;
use App\Support\SsoCesmac;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\Request as PedidoHttp;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// "Entrar com a conta CESMAC" (SSO da instituição, OAuth2 com código de autorização). Só entra quem já
// tem conta cadastrada pela CITEC, achada pelo usuário CESMAC ou pela matrícula (o "sub" do token).
class LoginCesmacTest extends TestCase
{
    private const CLIENTE = 'citec-projetos';

    private const RETORNO = 'http://localhost/login/cesmac/retorno';

    private const SSO = 'https://sso.cesmac.edu.br';

    // O emissor do token (o "issuer" da descoberta), hoje o mesmo endereço do SSO.
    private const EMISSOR = 'https://sso.cesmac.edu.br';

    private const FALHOU = 'Não conseguimos entrar com a conta CESMAC agora. Tente de novo em alguns minutos.';

    private const SEM_ACESSO = 'Sua conta CESMAC ainda não tem acesso ao gerenciador. Peça à equipe CITEC.';

    /** @var array<string, \OpenSSLAsymmetricKey> */
    private array $chaves = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->sairDaConta();
        config(['services.sso_cesmac' => ['base_url' => self::SSO, 'client_id' => self::CLIENTE, 'redirect_uri' => self::RETORNO, 'issuer' => self::EMISSOR]]);
        Http::preventStrayRequests();

    }

    public function test_emissor_padrao_e_o_publicado_pelo_sso(): void
    {
        // O .env local define SSO_CESMAC_ISSUER: tira a variável do ambiente para ler o padrão do config.
        $salvo = [getenv('SSO_CESMAC_ISSUER'), $_ENV['SSO_CESMAC_ISSUER'] ?? null, $_SERVER['SSO_CESMAC_ISSUER'] ?? null];
        putenv('SSO_CESMAC_ISSUER');
        unset($_ENV['SSO_CESMAC_ISSUER'], $_SERVER['SSO_CESMAC_ISSUER']);

        try {
            $servicos = require config_path('services.php');
        } finally {
            if ($salvo[0] !== false) {
                putenv('SSO_CESMAC_ISSUER='.$salvo[0]);
            }
            if ($salvo[1] !== null) {
                $_ENV['SSO_CESMAC_ISSUER'] = $salvo[1];
            }
            if ($salvo[2] !== null) {
                $_SERVER['SSO_CESMAC_ISSUER'] = $salvo[2];
            }
        }

        $this->assertSame('https://sso.cesmac.edu.br', $servicos['sso_cesmac']['issuer']);
    }

    // --- Apoio: chaves RSA, token assinado e o SSO falso ---

    private function chave(string $kid): \OpenSSLAsymmetricKey
    {
        return $this->chaves[$kid] ??= openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    }

    private function jwks(string ...$kids): array
    {
        $base64url = fn (string $bytes) => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');

        return ['keys' => array_map(function (string $kid) use ($base64url) {
            $rsa = openssl_pkey_get_details($this->chave($kid))['rsa'];

            return ['kty' => 'RSA', 'kid' => $kid, 'use' => 'sig', 'alg' => 'RS256', 'n' => $base64url($rsa['n']), 'e' => $base64url($rsa['e'])];
        }, $kids)];
    }

    private function token(array $claims = [], string $kid = 'chave-1', ?\OpenSSLAsymmetricKey $assinarCom = null): string
    {
        $agora = Carbon::now()->getTimestamp();
        openssl_pkey_export($assinarCom ?? $this->chave($kid), $privada);

        return JWT::encode([
            'sub' => 'ana.souza', 'aud' => self::CLIENTE, 'iss' => self::EMISSOR, 'iat' => $agora, 'exp' => $agora + 3600, ...$claims,
        ], $privada, 'RS256', $kid);
    }

    // O "user" da resposta não é assinado: o sistema deve ignorá-lo (por isso aponta para outra pessoa).
    private function ssoResponde(string $token, ?array $jwks = null): void
    {
        Http::fake([
            self::SSO.'/api/oauth/token' => Http::response([
                'access_token' => $token, 'refresh_token' => 'abc123', 'token_type' => 'Bearer', 'expires_in' => 3600,
                'user' => ['sub' => 'citec'],
            ]),
            self::SSO.'/.well-known/jwks.json' => Http::response($jwks ?? $this->jwks('chave-1')),
        ]);
    }

    // O code_challenge da última ida ao SSO (para conferir o code_verifier mandado na troca do código).
    private ?string $desafio = null;

    // Começa pelo botão (guarda state e code_verifier na sessão) e devolve o state que foi para o SSO.
    private function iniciar(): string
    {
        $parametros = $this->idaAoSso();
        $this->desafio = $parametros['code_challenge'];

        return $parametros['state'];
    }

    private function idaAoSso(): array
    {
        $destino = $this->get(route('login.cesmac'))->assertRedirect()->headers->get('Location');
        parse_str((string) parse_url($destino, PHP_URL_QUERY), $parametros);

        return $parametros;
    }

    // PKCE S256: o challenge é o SHA-256 do verifier em base64url sem "=".
    private static function desafioDe(string $verificador): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verificador, true)), '+/', '-_'), '=');
    }

    private function voltarDoSso(array $parametros)
    {
        return $this->get(route('login.cesmac.retorno', $parametros));
    }

    private function ana(): Usuario
    {
        return Usuario::porEmail('ana.souza@cesmac.edu.br');
    }

    private function assertRecusado($resposta, string $mensagem): void
    {
        $resposta->assertRedirect(route('login'))->assertSessionHas('aviso', $mensagem);
        $this->assertGuest();
    }

    // --- Ida para o SSO ---

    public function test_botao_leva_ao_sso_com_client_id_redirect_uri_e_state(): void
    {
        $destino = $this->get(route('login.cesmac'))->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith(self::SSO.'/?', $destino);
        parse_str(parse_url($destino, PHP_URL_QUERY), $parametros);
        $this->assertSame(self::CLIENTE, $parametros['client_id']);
        $this->assertGreaterThanOrEqual(32, strlen($parametros['state']));
        $this->assertSame(self::RETORNO, $parametros['redirect_uri']);
        $this->assertNotSame($parametros['state'], $this->iniciar(), 'cada ida tem um state novo');
    }

    public function test_ida_ao_sso_leva_o_code_challenge_s256(): void
    {
        $parametros = $this->idaAoSso();

        $this->assertSame('S256', $parametros['code_challenge_method']);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $parametros['code_challenge']);
        $this->assertNotSame($parametros['code_challenge'], $this->idaAoSso()['code_challenge'], 'cada ida tem um verifier novo');
    }

    public function test_sem_client_id_o_login_cesmac_fica_indisponivel(): void
    {
        config(['services.sso_cesmac.client_id' => '']);

        $this->assertFalse(SsoCesmac::configurado());
        $indisponivel = 'O login com a conta CESMAC ainda não está disponível. Tente de novo mais tarde.';
        $this->assertRecusado($this->get(route('login.cesmac')), $indisponivel);
        $this->assertRecusado($this->voltarDoSso(['code' => 'xyz', 'state' => 'abc']), $indisponivel);
        Http::assertNothingSent();
    }

    public function test_com_client_id_o_login_cesmac_esta_configurado(): void
    {
        $this->assertTrue(SsoCesmac::configurado());
    }

    public function test_quem_ja_entrou_nao_vai_ao_sso(): void
    {
        $this->entrarComo('citec@cesmac.edu.br');

        $this->get(route('login.cesmac'))->assertRedirect(route('raiz'));
    }

    // --- Volta do SSO: dá certo ---

    public function test_entra_pelo_usuario_cesmac(): void
    {
        $this->ssoResponde($this->token(['sub' => 'Ana.Souza']));
        $state = $this->iniciar();

        $this->voltarDoSso(['code' => 'codigo-1', 'state' => $state])->assertRedirect(route('raiz'));

        $this->assertAuthenticatedAs($this->ana());
        $this->assertTrue(Carbon::now()->equalTo($this->ana()->ultimo_acesso_em));
        Http::assertSent(fn (PedidoHttp $pedido) => $pedido->url() === self::SSO.'/api/oauth/token'
            && $pedido->isJson()
            && array_diff_key($pedido->data(), ['code_verifier' => 1]) === ['grant_type' => 'authorization_code', 'code' => 'codigo-1', 'client_id' => self::CLIENTE, 'redirect_uri' => self::RETORNO]
            && self::desafioDe($pedido->data()['code_verifier']) === $this->desafio);
    }

    // O verificador do PKCE vai junto com o state: sem ele na sessão, o retorno é recusado sem chamar o SSO.
    public function test_sem_code_verifier_na_sessao_nao_entra(): void
    {
        $this->ssoResponde($this->token());

        $resposta = $this->withSession([SsoCesmac::SESSAO_ESTADO => 'state-1'])->voltarDoSso(['code' => 'codigo-1', 'state' => 'state-1']);

        $this->assertRecusado($resposta, self::FALHOU);
        Http::assertNothingSent();
    }

    // Um state recusado também gasta o verifier: não sobra nada na sessão para uma segunda tentativa.
    public function test_retorno_recusado_apaga_o_code_verifier(): void
    {
        $this->iniciar();
        $this->voltarDoSso(['code' => 'codigo-1', 'state' => 'state-de-outra-pessoa']);

        $this->assertFalse(session()->has(SsoCesmac::SESSAO_VERIFICADOR));
    }

    public function test_sem_state_em_lugar_nenhum_recusa(): void
    {
        $this->iniciar();

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1']), 'Não conseguimos entrar com a conta CESMAC agora. Tente de novo em alguns minutos.');
        Http::assertNothingSent();
    }

    public function test_entra_pela_matricula(): void
    {
        $this->ana()->update(['login_cesmac' => '20261234']);
        $this->ssoResponde($this->token(['sub' => '20261234']));

        $this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()])->assertRedirect(route('raiz'));

        $this->assertAuthenticatedAs($this->ana());
    }

    // O login CESMAC costuma ser o e-mail institucional: "sub" com @cesmac.edu.br acha a conta pelo login.
    public function test_entra_com_sub_em_forma_de_email_cesmac(): void
    {
        $this->ssoResponde($this->token(['sub' => 'Ana.Souza@cesmac.edu.br']));

        $this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()])->assertRedirect(route('raiz'));

        $this->assertAuthenticatedAs($this->ana());
    }

    // O "sub" é um id que não é o login: tenta a parte antes do @ do "email" do token (só @cesmac.edu.br e só
    // com "email_verified" true).
    public function test_sub_sem_conta_tenta_o_email_cesmac_verificado_do_token(): void
    {
        $this->ssoResponde($this->token(['sub' => 'a1b2c3', 'email' => 'Ana.Souza@CESMAC.edu.br', 'email_verified' => true]));

        $this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()])->assertRedirect(route('raiz'));

        $this->assertAuthenticatedAs($this->ana());
    }

    /** @return array<string, array{0: array<string, mixed>}> */
    public static function emailNaoVerificado(): array
    {
        return [
            'sem email_verified' => [[]],
            'email_verified false' => [['email_verified' => false]],
            'email_verified em texto' => [['email_verified' => 'true']],
        ];
    }

    // E-mail não verificado pelo SSO pode ser de qualquer um: não acha conta (o "sub" continua valendo).
    #[DataProvider('emailNaoVerificado')]
    public function test_email_nao_verificado_no_token_nao_acha_conta(array $verificacao): void
    {
        $this->ssoResponde($this->token(['sub' => 'a1b2c3', 'email' => 'ana.souza@cesmac.edu.br', ...$verificacao]));

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]), self::SEM_ACESSO);
        $this->assertGuest();
    }

    public function test_sub_vale_mesmo_com_email_nao_verificado(): void
    {
        $this->ssoResponde($this->token(['sub' => 'ana.souza', 'email' => 'outra@cesmac.edu.br', 'email_verified' => false]));

        $this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()])->assertRedirect(route('raiz'));

        $this->assertAuthenticatedAs($this->ana());
    }

    // O preferred_username pode ser editável pela pessoa no SSO: não serve para achar a conta.
    public function test_preferred_username_nao_acha_conta(): void
    {
        $this->ssoResponde($this->token(['sub' => 'a1b2c3', 'preferred_username' => 'ana.souza']));

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]), self::SEM_ACESSO);
    }

    public function test_email_de_outro_dominio_no_token_nao_acha_conta(): void
    {
        Log::spy();
        $this->ssoResponde($this->token(['sub' => 'a1b2c3', 'email' => 'ana.souza@gmail.com', 'preferred_username' => 'Outra.Pessoa@cesmac.edu.br']));

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]), self::SEM_ACESSO);
        Log::shouldHaveReceived('info')->with('SSO CESMAC: login sem conta no gerenciador', ['logins' => ['a1b2c3']])->once();
    }

    // O sub acha conta: ela vale, mesmo que o email aponte para outra pessoa.
    public function test_sub_que_acha_conta_vem_antes_do_email(): void
    {
        $this->ssoResponde($this->token(['sub' => 'ana.souza', 'email' => 'lucas.pereira@cesmac.edu.br']));

        $this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]);

        $this->assertAuthenticatedAs($this->ana());
    }

    // O email só é olhado depois de o token passar em todas as conferências.
    public function test_email_cesmac_em_token_mal_assinado_nao_entra(): void
    {
        $outra = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->ssoResponde($this->token(['sub' => 'a1b2c3', 'email' => 'ana.souza@cesmac.edu.br'], assinarCom: $outra));

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]), self::FALHOU);
    }

    // "Lembrar de mim" no SSO: o botão leva ?lembrar=1, que fica na sessão com o state até a volta.
    public function test_sso_com_lembrar_deixa_o_cookie_de_30_dias(): void
    {
        $this->ssoResponde($this->token());
        $destino = $this->get(route('login.cesmac', ['lembrar' => 1]))->assertRedirect()->headers->get('Location');
        parse_str((string) parse_url($destino, PHP_URL_QUERY), $parametros);
        $this->assertArrayNotHasKey('lembrar', $parametros, 'o SSO não recebe o lembrar');

        $resposta = $this->voltarDoSso(['code' => 'codigo-1', 'state' => $parametros['state']])->assertRedirect(route('raiz'));

        $ana = $this->ana();
        $cookie = $resposta->getCookie(Auth::guard('web')->getRecallerName());
        $this->assertNotNull($cookie);
        $this->assertStringStartsWith($ana->id.'|'.$ana->remember_token.'|', $cookie->getValue());
        $this->assertSame(Carbon::now()->addDays(30)->getTimestamp(), $cookie->getExpiresTime());
        $this->assertFalse(session()->has(SsoCesmac::SESSAO_LEMBRAR), 'o pedido vale uma vez só');
    }

    public function test_sso_sem_lembrar_nao_deixa_cookie(): void
    {
        $this->ssoResponde($this->token());

        $resposta = $this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()])->assertRedirect(route('raiz'));

        $this->assertAuthenticatedAs($this->ana());
        $resposta->assertCookieMissing(Auth::guard('web')->getRecallerName());
    }

    public function test_quem_entra_pelo_sso_nao_precisa_trocar_a_senha_temporaria(): void
    {
        $this->ana()->forceFill(['trocar_senha' => true])->save();
        $this->ssoResponde($this->token());
        $this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]);

        $this->get(route('raiz'))->assertOk();
    }

    public function test_conta_desativada_depois_do_login_pelo_sso_sai_do_sistema(): void
    {
        $this->ssoResponde($this->token());
        $this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]);
        auth()->user()->update(['ativo' => false]); // a mesma instância que a sessão guarda (como nos testes do login)

        $this->get(route('raiz'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    // A chave do SSO mudou: o JWKS guardado não tem o kid novo, então busca de novo uma vez.
    public function test_busca_as_chaves_de_novo_quando_o_kid_e_desconhecido(): void
    {
        Http::fake([
            self::SSO.'/api/oauth/token' => Http::sequence()
                ->push(['access_token' => $this->token(kid: 'chave-1')])
                ->push(['access_token' => $this->token(kid: 'chave-2')]),
            self::SSO.'/.well-known/jwks.json' => Http::sequence()
                ->push($this->jwks('chave-1'))
                ->push($this->jwks('chave-2')),
        ]);

        $this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()])->assertRedirect(route('raiz'));
        $this->post(route('sair'));
        $this->voltarDoSso(['code' => 'codigo-2', 'state' => $this->iniciar()])->assertRedirect(route('raiz'));

        $this->assertAuthenticatedAs($this->ana());
        Http::assertSentCount(4);
    }

    // Uma resposta estranha do JWKS (ex.: o SSO num momento ruim) não pode ficar guardada e travar o login por uma hora.
    public function test_jwks_estranho_nao_fica_guardado(): void
    {
        Http::fake([
            self::SSO.'/api/oauth/token' => Http::response(['access_token' => $this->token()]),
            self::SSO.'/.well-known/jwks.json' => Http::sequence()->push([])->push($this->jwks('chave-1')),
        ]);

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]), self::FALHOU);
        $this->voltarDoSso(['code' => 'codigo-2', 'state' => $this->iniciar()])->assertRedirect(route('raiz'));

        $this->assertAuthenticatedAs($this->ana());
    }

    // O campus todo sai por um IP só: o limite do retorno é folgado (o SSO já autenticou a pessoa).
    public function test_retorno_aguenta_60_por_minuto_do_mesmo_ip(): void
    {
        foreach (range(1, 60) as $vez) {
            $this->voltarDoSso(['code' => 'x', 'state' => 'y'])->assertRedirect(route('login'));
        }

        $this->voltarDoSso(['code' => 'x', 'state' => 'y'])->assertTooManyRequests();
    }

    // --- Volta do SSO: não entra ---

    public function test_quem_nao_tem_conta_recebe_aviso_simples(): void
    {
        $this->ssoResponde($this->token(['sub' => 'outra.pessoa']));

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]), self::SEM_ACESSO);
    }

    public function test_conta_desativada_nao_entra(): void
    {
        $this->ana()->update(['ativo' => false]);
        $this->ssoResponde($this->token());

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]), 'Sua conta está desativada. Fale com a equipe CITEC.');
    }

    public function test_state_diferente_nao_entra_nem_chama_o_sso(): void
    {
        $this->ssoResponde($this->token());
        $this->iniciar();

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => 'state-de-outra-pessoa']), self::FALHOU);
        Http::assertNothingSent();
    }

    public function test_sem_state_nao_entra(): void
    {
        $this->ssoResponde($this->token());
        $this->iniciar();

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1']), self::FALHOU);
        Http::assertNothingSent();
    }

    public function test_sem_ter_passado_pelo_botao_nao_entra(): void
    {
        $this->ssoResponde($this->token());

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => 'qualquer']), self::FALHOU);
    }

    public function test_state_so_vale_uma_vez(): void
    {
        $this->ssoResponde($this->token(['sub' => 'outra.pessoa']));
        $state = $this->iniciar();
        $this->voltarDoSso(['code' => 'codigo-1', 'state' => $state]);

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $state]), self::FALHOU);
    }

    public function test_sso_devolve_erro(): void
    {
        $this->ssoResponde($this->token());

        $this->assertRecusado($this->voltarDoSso(['error' => 'access_denied', 'state' => $this->iniciar()]), self::FALHOU);
        Http::assertNothingSent();
    }

    public function test_sso_fora_do_ar_na_troca_do_codigo(): void
    {
        Http::fake([self::SSO.'/*' => Http::response(['error' => 'invalid_grant'], 400)]);

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]), self::FALHOU);
    }

    public function test_token_de_outro_emissor_nao_entra(): void
    {
        $this->ssoResponde($this->token(['iss' => 'https://sso-falso.example.com']));

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]), self::FALHOU);
    }

    public function test_token_sem_emissor_nao_entra(): void
    {
        $this->ssoResponde($this->token(['iss' => null]));

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]), self::FALHOU);
    }

    public function test_token_para_outro_sistema_nao_entra(): void
    {
        $this->ssoResponde($this->token(['aud' => 'outro-sistema']));

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]), self::FALHOU);
    }

    public function test_assinatura_falsa_nao_entra_e_fica_no_log(): void
    {
        Log::spy();
        $falsa = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->ssoResponde($this->token(assinarCom: $falsa));

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]), self::FALHOU);
        Log::shouldHaveReceived('warning')->withArgs(fn (string $mensagem) => str_contains($mensagem, 'SSO CESMAC'))->once();
    }

    public function test_token_vencido_nao_entra(): void
    {
        $vencido = Carbon::now()->subMinutes(10)->getTimestamp();
        $this->ssoResponde($this->token(['iat' => $vencido - 3600, 'exp' => $vencido]));

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]), self::FALHOU);
    }

    public function test_token_assinado_com_outro_algoritmo_nao_entra(): void
    {
        $hs256 = JWT::encode(['sub' => 'ana.souza', 'aud' => self::CLIENTE, 'exp' => Carbon::now()->getTimestamp() + 3600], 'segredo-qualquer-com-tamanho-suficiente!!', 'HS256', 'chave-1');
        $this->ssoResponde($hs256);

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]), self::FALHOU);
    }

    public function test_token_sem_sub_nao_entra(): void
    {
        $this->ssoResponde($this->token(['sub' => '']));

        $this->assertRecusado($this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]), self::FALHOU);
    }

    // --- A CITEC (que não existe no SSO) continua entrando com email e senha ---

    public function test_login_por_email_e_senha_continua_funcionando_para_a_citec(): void
    {
        Livewire::test(Entrar::class)->set('email', 'citec@cesmac.edu.br')->set('senha', Usuario::SENHA_EXEMPLO)
            ->call('entrar')->assertHasNoErrors()->assertRedirect(route('raiz'));

        $this->assertAuthenticatedAs(Usuario::porEmail('citec@cesmac.edu.br'));
    }

    public function test_senha_temporaria_ainda_obriga_a_citec_a_trocar(): void
    {
        $citec = Usuario::porEmail('citec@cesmac.edu.br');
        $citec->forceFill(['trocar_senha' => true])->save();
        $this->actingAs($citec);

        $this->get(route('raiz'))->assertRedirect(route('senha.trocar'));
    }

    public function test_aviso_do_sso_aparece_na_tela_de_login(): void
    {
        $this->ssoResponde($this->token(['sub' => 'outra.pessoa']));
        $this->voltarDoSso(['code' => 'codigo-1', 'state' => $this->iniciar()]);

        $html = $this->get(route('login'))->assertOk()->getContent();
        // Todo aviso que chega na etapa "entrar" é de algo que deu errado: aparece como erro e o Cesmaquinho reage.
        $aviso = $this->assertSeletor($html, '#aviso-acesso[role=alert][x-init*="login-erro"]', 1, self::SEM_ACESSO);
        $this->assertStringContainsString('bg-red-50', $aviso->attr('class'));
    }

    // --- O botão na tela de login ---

    public function test_botao_aparece_na_tela_de_login(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();

        $botao = $this->assertSeletor($html, 'a#entrar-cesmac', 1, '/^\s*Entrar com CESMAC\s*$/');
        $this->assertSame(route('login.cesmac'), $botao->attr('href'));
        $this->assertNull($botao->attr('wire:navigate'), 'ida ao SSO é navegação comum, sai do site');
        // Fica dentro do cartão (o Cesmaquinho reage ao foco nele), mas fora do formulário de email e senha.
        $this->assertSeletor($html, '#cartao-acesso #entrar-cesmac', 1);
        $this->assertSeletor($html, '#cartao-login #entrar-cesmac', 0);
    }

    public function test_sem_client_id_o_botao_aparece_e_o_clique_volta_ao_login_com_aviso(): void
    {
        config(['services.sso_cesmac.client_id' => '']);
        $indisponivel = 'O login com a conta CESMAC ainda não está disponível. Tente de novo mais tarde.';

        $html = $this->get(route('login'))->assertOk()->getContent();
        $botao = $this->assertSeletor($html, 'a#entrar-cesmac', 1, '/^\s*Entrar com CESMAC\s*$/');
        $this->assertSeletor($html, '#cartao-login', 1);

        $this->assertRecusado($this->get($botao->attr('href')), $indisponivel);
        Http::assertNothingSent();

        $html = $this->get(route('login'))->assertOk()->getContent();
        $this->assertSeletor($html, '#aviso-acesso[role=alert]', 1, $indisponivel);
        $this->assertSeletor($html, '#entrar-cesmac', 1);
    }

    public function test_botao_some_nas_etapas_de_esqueci_a_senha(): void
    {
        $tela = Livewire::test(Entrar::class);
        $this->assertSeletor($tela->html(), '#entrar-cesmac', 1);

        $tela->call('esqueciSenha');
        $this->assertSeletor($tela->html(), '#cartao-esqueci', 1);
        $this->assertSeletor($tela->html(), '#entrar-cesmac', 0);

        $tela->set('etapa', 'codigo');
        $this->assertSeletor($tela->html(), '#entrar-cesmac', 0);

        $tela->call('voltar');
        $this->assertSeletor($tela->html(), '#entrar-cesmac', 1);
    }
}
