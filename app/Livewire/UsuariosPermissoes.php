<?php

namespace App\Livewire;

use App\Models\Quadro;
use App\Models\Usuario;
use App\Support\PreviaAcessos;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

// Usuários e permissões. As contas são de verdade desde 03/11/2026: a CITEC cadastra pelo email acadêmico
// e a pessoa recebe a senha temporária por email (não há cadastro aberto). Os perfis ainda são a prévia
// de 27/10 (App\Support\PreviaAcessos): montar ou editar perfil só vive na tela, e uma conta só recebe um
// dos perfis prontos ou o Personalizado. Desde 16/12/2026 só o perfil CITEC abre esta tela, e há uma conta
// CITEC só (o email do setor): o perfil não é dado a nenhuma outra, e a conta CITEC não perde o perfil, não
// é desativada nem excluída.
class UsuariosPermissoes extends Component
{
    // O boot roda na montagem e em cada ação: quem perde o acesso com a tela aberta é recusado na hora.
    public function boot(): void
    {
        $this->authorize('gerenciar-usuarios');
    }

    // "usuarios" (padrão) ou "perfis".
    #[Url(except: 'usuarios')]
    public string $aba = 'usuarios';

    // Janela aberta: "" (nenhuma), "usuario" ou "perfil".
    public string $painel = '';

    public array $perfis = [];

    // Usuário em edição (editando = id; null = novo).
    public array $formUsuario = [];

    // Confirmação depois de salvar (ex.: para onde a senha temporária foi).
    public string $avisoUsuarios = '';

    // Perfil em edição: base é o "Começar a partir de" do perfil novo.
    public array $formPerfil = [];

    // Permissões antes da última mudança, para ajustar as dependências (perfil ou usuário personalizado).
    private array $permissoesAntes = [];

    public function mount(): void
    {
        $this->perfis = PreviaAcessos::perfis();
        if (! in_array($this->aba, ['usuarios', 'perfis'], true)) {
            $this->aba = 'usuarios';
        }
    }

    public function mudarAba(string $aba): void
    {
        if (in_array($aba, ['usuarios', 'perfis'], true)) {
            $this->aba = $aba;
        }
    }

    public function fecharPainel(): void
    {
        $this->painel = '';
        $this->resetValidation();
    }

    // --- Usuários ---

    public function novoUsuario(): void
    {
        $this->formUsuario = ['editando' => null, 'nome' => '', 'acesso' => 'academico', 'login_cesmac' => '', 'email' => '', 'perfil' => '', 'permissoes' => []];
        $this->abrir('usuario');
    }

    public function editarUsuario(int $id): void
    {
        $usuario = Usuario::find($id);
        if ($usuario && $this->podeEditar($usuario)) {
            $this->formUsuario = ['editando' => $usuario->id, 'nome' => $usuario->nome, 'acesso' => $usuario->usaSenha() ? 'externo' : 'academico',
                'login_cesmac' => (string) $usuario->login_cesmac, 'email' => (string) $usuario->email,
                'perfil' => $usuario->perfil, 'permissoes' => $usuario->permissoesDoCatalogo()];
            $this->abrir('usuario');
        }
    }

    public function updatingFormUsuario(mixed $valor, ?string $chave = null): void
    {
        $this->permissoesAntes = $this->formUsuario['permissoes'] ?? [];
    }

    // Trocar o perfil descarta as chaves (Personalizado sempre começa desligado); ligar ou desligar uma
    // chave ajusta as dependências, como no montador de perfil.
    public function updatedFormUsuario(mixed $valor, ?string $chave = null): void
    {
        if ($chave === 'perfil') {
            $this->formUsuario['permissoes'] = [];
            if ($valor === 'citec') {
                $this->formUsuario['acesso'] = 'externo'; // a CITEC não existe no SSO
            }
        } elseif ($chave === 'permissoes' || str_starts_with($chave, 'permissoes.')) {
            $this->formUsuario['permissoes'] = PreviaAcessos::ajustarDependencias($this->permissoesAntes, (array) $this->formUsuario['permissoes']);
        }
    }

    // Conta acadêmica: entra pelo SSO e precisa do usuário CESMAC ou da matrícula (o email é contato opcional).
    // Conta externa (parcerias e a CITEC): entra com email, de qualquer domínio, e recebe a senha temporária.
    // Passar para externa manda a senha temporária; passar para acadêmica apaga a senha.
    public function salvarUsuario(): void
    {
        $editando = $this->formUsuario['editando'] ?? null;
        $atual = $editando !== null ? Usuario::findOrFail($editando) : null;
        abort_if($atual && ! $this->podeEditar($atual), 403);
        // O perfil CITEC não é dado a nenhuma conta (há uma só, a do setor).
        $perfisPermitidos = [...array_column(PreviaAcessos::perfisAtribuiveis(), 'id'), PreviaAcessos::PERSONALIZADO];
        // A conta CITEC continua CITEC: quem administra não pode se trancar do lado de fora.
        $mantemCitec = (bool) $atual?->ehCitec();
        if ($mantemCitec) {
            $this->formUsuario['perfil'] = 'citec';
            $perfisPermitidos[] = 'citec';
        }
        $citec = $mantemCitec || ($this->formUsuario['perfil'] ?? '') === 'citec';
        // Desenvolvedor e Cliente veem os projetos pelo login CESMAC: sem ele, não veriam nenhum.
        $ligadoAProjetos = in_array($this->formUsuario['perfil'] ?? null, PreviaAcessos::PERFIS_LIGADOS_A_PROJETOS, true);
        $this->formUsuario['email'] = Usuario::normalizarEmail($this->formUsuario['email'] ?? '');
        $academico = ($this->formUsuario['acesso'] ?? null) === 'academico';
        $emailRepetido = Usuario::whereRaw('lower(email) = ?', [$this->formUsuario['email']])->when($editando, fn ($consulta) => $consulta->whereKeyNot($editando))->exists();
        $loginCesmacRepetido = function ($atributo, $login, $falhar) use ($editando) {
            if (Usuario::where('login_cesmac', $login)->when($editando, fn ($consulta) => $consulta->whereKeyNot($editando))->exists()) {
                $falhar('Esse login CESMAC já está em outra conta.');
            }
        };
        $this->validate([
            'formUsuario.nome' => ['required', 'string', 'max:120'],
            'formUsuario.acesso' => ['required', match (true) {
                $citec => 'in:externo',
                $ligadoAProjetos => 'in:academico',
                default => 'in:academico,externo',
            }],
            'formUsuario.email' => [Rule::requiredIf(! $academico), 'nullable', 'email', 'max:160', function ($atributo, $email, $falhar) use ($emailRepetido) {
                if ($emailRepetido) {
                    $falhar('Já existe uma conta com esse email.');
                }
            }],
            'formUsuario.login_cesmac' => $academico
                ? ['required', 'string', 'max:60', 'regex:'.Usuario::FORMATO_LOGIN_CESMAC, $loginCesmacRepetido]
                : ['nullable'],
            // Só os perfis prontos: os montados aqui ainda são prévia e somem ao recarregar.
            'formUsuario.perfil' => ['required', 'in:'.implode(',', $perfisPermitidos)],
            'formUsuario.permissoes' => ['array', 'required_if:formUsuario.perfil,'.PreviaAcessos::PERSONALIZADO],
            'formUsuario.permissoes.*' => ['in:'.implode(',', array_keys(PreviaAcessos::PERMISSOES))],
        ], [
            'formUsuario.nome.required' => 'Informe o nome.',
            'formUsuario.acesso.in' => match (true) {
                $citec => 'A conta da CITEC entra com email e senha.',
                $ligadoAProjetos => 'Desenvolvedor e Cliente entram com a conta CESMAC: escolha Acadêmico e informe a matrícula ou o usuário CESMAC.',
                default => 'Escolha acadêmico ou externo.',
            },
            'formUsuario.email.required' => 'Informe o email. A pessoa entra com ele.',
            'formUsuario.email.email' => 'Confira o email: falta algo, como o @.',
            'formUsuario.login_cesmac.required' => 'Informe a matrícula, o usuário ou o e-mail @'.Usuario::DOMINIO.'.',
            'formUsuario.login_cesmac.regex' => 'Use a matrícula, o usuário ou o e-mail @'.Usuario::DOMINIO.', sem espaços.',
            'formUsuario.login_cesmac.max' => 'Use até 60 caracteres.',
            'formUsuario.perfil.required' => 'Escolha o perfil.',
            'formUsuario.perfil.in' => 'Escolha um dos perfis prontos ou o Personalizado.',
            'formUsuario.permissoes.required_if' => 'Ligue pelo menos uma permissão.',
            'formUsuario.permissoes.*.in' => 'Essa permissão não existe.',
        ]);

        // O modelo grava email e login CESMAC normalizados (minúsculas, sem espaços nas pontas). Conta externa
        // fica sem login CESMAC: é ele que diz o tipo da conta.
        $dados = array_intersect_key($this->formUsuario, array_flip(['nome', 'email', 'login_cesmac', 'perfil']));
        $dados['nome'] = trim($dados['nome']);
        if (! $academico) {
            $dados['login_cesmac'] = null;
        }
        // As chaves só valem no Personalizado; num perfil, as permissões são as dele.
        $dados['permissoes'] = $dados['perfil'] === PreviaAcessos::PERSONALIZADO
            ? PreviaAcessos::ajustarDependencias([], $this->formUsuario['permissoes'])
            : null;

        try {
            if ($atual) {
                $conta = $atual;
                $senhaEnviada = $atual->atualizar($dados);
            } else {
                $conta = Usuario::criar($dados);
                $senhaEnviada = $conta->usaSenha();
            }
        } catch (\Throwable $erro) {
            report($erro);
            $this->addError('formUsuario.email', $atual
                ? 'Não conseguimos mandar o email com a senha agora, então nada foi alterado. Tente de novo em alguns minutos.'
                : 'Não conseguimos mandar o email com a senha agora, então a conta não foi criada. Tente de novo em alguns minutos.');

            return;
        }
        $this->avisoUsuarios = match (true) {
            ! $atual && $senhaEnviada => "Pronto! {$conta->nome} recebeu a senha temporária em {$conta->email}.",
            ! $atual => "Pronto! {$conta->nome} já pode entrar com a conta CESMAC.",
            $senhaEnviada => "{$conta->nome} agora entra com email e senha e recebeu a senha temporária em {$conta->email}.",
            default => "Dados de {$conta->nome} salvos.",
        };
        $this->fecharPainel();
    }

    // Valida o login CESMAC como vai ser gravado, sem mexer no que está digitado no formulário.
    protected function prepareForValidation($atributos): array
    {
        if (isset($atributos['formUsuario']['login_cesmac'])) {
            $atributos['formUsuario']['login_cesmac'] = (string) Usuario::normalizarLoginCesmac($atributos['formUsuario']['login_cesmac']);
        }

        return $atributos;
    }

    // A conta da CITEC não se desativa (é quem administra), e ninguém desativa a si mesmo.
    public function alternarAtivo(int $id): void
    {
        $usuario = Usuario::find($id);
        if ($usuario && $this->podeDesativarOuExcluir($usuario)) {
            $usuario->update(['ativo' => ! $usuario->ativo]);
            $this->avisoUsuarios = $usuario->ativo ? "{$usuario->nome} pode entrar de novo." : "{$usuario->nome} não consegue mais entrar.";
        }
    }

    // Exclui a conta de vez (16/12/2026). Recados e confirmações do cliente ficam, com o nome do autor em texto
    // (a chave estrangeira vira nula). As matrículas/usuários CESMAC nos projetos ("Acesso CESMAC") são do
    // projeto e não mudam: uma conta nova com o mesmo login volta a ver os mesmos projetos.
    public function excluirUsuario(int $id): void
    {
        $usuario = Usuario::find($id);
        if ($usuario && $this->podeDesativarOuExcluir($usuario)) {
            $usuario->delete();
            $this->avisoUsuarios = "{$usuario->nome} foi excluído.";
            if (($this->formUsuario['editando'] ?? null) === $usuario->id) {
                $this->fecharPainel();
            }
        }
    }

    // Nem a conta CITEC nem a própria conta.
    public function podeDesativarOuExcluir(Usuario $usuario): bool
    {
        return ! $usuario->ehCitec() && ! $usuario->is(Auth::user());
    }

    // --- Perfis ---

    public function novoPerfil(): void
    {
        $this->formPerfil = ['editando' => null, 'nome' => '', 'cor' => 'cinza', 'base' => '', 'permissoes' => []];
        $this->abrir('perfil');
    }

    public function editarPerfil(string $id): void
    {
        $perfil = $this->perfil($id);
        if ($perfil && ! $perfil['travado'] && ! isset($perfil['escopo'])) {
            $this->formPerfil = ['editando' => $id, 'nome' => $perfil['nome'], 'cor' => $perfil['cor'], 'base' => '', 'permissoes' => $perfil['permissoes']];
            $this->abrir('perfil');
        }
    }

    // Perfil ligado a projetos não se duplica: a cópia viraria um perfil comum, sem o escopo.
    public function duplicarPerfil(string $id): void
    {
        $perfil = $this->perfil($id);
        if ($perfil && ! isset($perfil['escopo'])) {
            $this->formPerfil = ['editando' => null, 'nome' => "{$perfil['nome']} (cópia)", 'cor' => $perfil['cor'], 'base' => '', 'permissoes' => $perfil['permissoes']];
            $this->abrir('perfil');
        }
    }

    // Só perfil montado pela CITEC e sem ninguém usando.
    public function excluirPerfil(string $id): void
    {
        if ($this->podeExcluir($id)) {
            $this->perfis = array_values(array_filter($this->perfis, fn ($perfil) => $perfil['id'] !== $id));
        }
    }

    public function podeExcluir(string $id): bool
    {
        return ! in_array($id, array_column(PreviaAcessos::perfis(), 'id'), true) && $this->usuariosDoPerfil($id) === 0;
    }

    public function updatingFormPerfil(mixed $valor, ?string $chave = null): void
    {
        $this->permissoesAntes = $this->formPerfil['permissoes'] ?? [];
    }

    public function updatedFormPerfil(mixed $valor, ?string $chave = null): void
    {
        if ($chave === 'base') {
            $this->formPerfil['permissoes'] = $this->perfil((string) $valor)['permissoes'] ?? $this->formPerfil['permissoes'];
        } elseif ($chave === 'permissoes' || str_starts_with($chave, 'permissoes.')) {
            $this->formPerfil['permissoes'] = PreviaAcessos::ajustarDependencias($this->permissoesAntes, (array) $this->formPerfil['permissoes']);
        }
    }

    public function salvarPerfil(): void
    {
        $editando = $this->formPerfil['editando'] ?? null;
        $this->formPerfil['nome'] = trim((string) ($this->formPerfil['nome'] ?? ''));
        $outros = collect($this->perfis)->reject(fn ($perfil) => $perfil['id'] === $editando)->map(fn ($perfil) => Str::lower($perfil['nome']))->all();
        $this->validate([
            'formPerfil.nome' => ['required', 'string', 'max:60', function ($atributo, $nome, $falhar) use ($outros) {
                if (in_array(Str::lower($nome), $outros, true)) {
                    $falhar('Já existe um perfil com esse nome.');
                }
            }],
            'formPerfil.cor' => ['required', 'in:'.implode(',', array_keys(PreviaAcessos::CORES))],
            'formPerfil.permissoes' => ['required', 'array'],
        ], [
            'formPerfil.nome.required' => 'Dê um nome ao perfil.',
            'formPerfil.permissoes.required' => 'Marque ao menos uma permissão.',
        ]);

        $dados = ['nome' => $this->formPerfil['nome'], 'cor' => $this->formPerfil['cor'], 'permissoes' => $this->formPerfil['permissoes']];
        if ($editando === null) {
            $id = Str::slug($dados['nome']) ?: 'perfil'; // nome só de símbolos
            while ($this->perfil($id)) {
                $id .= '-1';
            }
            $this->perfis[] = ['id' => $id, ...$dados, 'travado' => false];
        } else {
            $this->perfis = array_map(fn ($perfil) => $perfil['id'] === $editando ? [...$perfil, ...$dados] : $perfil, $this->perfis);
        }
        $this->fecharPainel();
    }

    // Uma consulta só por renderização, mesmo com vários cartões de perfil.
    private ?array $contagemPorPerfil = null;

    public function usuariosDoPerfil(string $id): int
    {
        $this->contagemPorPerfil ??= Usuario::selectRaw('perfil, count(*) as total')->groupBy('perfil')->pluck('total', 'perfil')->all();

        return (int) ($this->contagemPorPerfil[$id] ?? 0);
    }

    // A conta da CITEC só é editada por quem também é CITEC.
    public function podeEditar(Usuario $usuario): bool
    {
        return ! $usuario->ehCitec() || Auth::user()->ehCitec();
    }

    public function perfil(string $id): ?array
    {
        return collect($this->perfis)->firstWhere('id', $id);
    }

    private function abrir(string $painel): void
    {
        $this->resetValidation();
        $this->painel = $painel;
    }

    // "Nunca entrou", "Hoje", "Ontem" ou a data.
    private static function ultimoAcesso(?Carbon $quando): string
    {
        return match (true) {
            $quando === null => 'Nunca entrou',
            $quando->isToday() => 'Hoje',
            $quando->isYesterday() => 'Ontem',
            default => $quando->format('d/m/Y'),
        };
    }

    public function render(): View
    {
        // O menu lateral é o mesmo das áreas do quadro: leva ao semestre vigente.
        $usuarios = Usuario::orderByRaw("perfil <> 'citec'")->orderBy('nome')->get()
            ->map(fn (Usuario $usuario) => [
                'id' => $usuario->id, 'nome' => $usuario->nome, 'email' => $usuario->login_cesmac ?? $usuario->email, 'perfil' => $usuario->perfil,
                'ativo' => $usuario->ativo, 'acesso' => self::ultimoAcesso($usuario->ultimo_acesso_em),
                'eu' => $usuario->is(Auth::user()),
            ])->all();

        return view('livewire.usuarios-permissoes', [
            'usuarios' => $usuarios,
            'quadro' => Quadro::vigenteOuCriar(),
            'quadros' => Quadro::recentesPrimeiro()->withCount('projetos')->get(),
        ])->title('Usuários e permissões · Projetos CITEC');
    }
}
