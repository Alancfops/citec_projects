<?php

namespace App\Livewire;

use App\Models\Quadro;
use App\Support\PreviaAcessos;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

// Usuários e permissões (prévia visual de 27/10/2026, para o usuário validar com as equipes): usuários
// e perfis de exemplo (App\Support\PreviaAcessos) que só vivem na tela, sem banco e sem login de
// verdade. A CITEC cadastra os usuários (não há cadastro aberto) e monta perfis com as permissões;
// o perfil CITEC tem acesso total e não muda, para ninguém se trancar do lado de fora.
class UsuariosPermissoes extends Component
{
    // "usuarios" (padrão) ou "perfis".
    #[Url(except: 'usuarios')]
    public string $aba = 'usuarios';

    // Janela aberta: "" (nenhuma), "usuario" ou "perfil".
    public string $painel = '';

    public array $usuarios = [];

    public array $perfis = [];

    // Usuário em edição (null = novo).
    public array $formUsuario = [];

    // Perfil em edição: base é o "Começar a partir de" do perfil novo.
    public array $formPerfil = [];

    // Permissões antes da última mudança, para ajustar as dependências.
    private array $permissoesAntes = [];

    public function mount(): void
    {
        $this->usuarios = PreviaAcessos::usuarios();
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
        $this->formUsuario = ['editando' => null, 'nome' => '', 'usuario' => '', 'email' => '', 'perfil' => '', 'senha' => $this->senhaTemporaria()];
        $this->abrir('usuario');
    }

    public function editarUsuario(string $usuario): void
    {
        $dados = $this->usuario($usuario);
        if ($dados) {
            $this->formUsuario = ['editando' => $usuario, ...array_intersect_key($dados, array_flip(['nome', 'usuario', 'email', 'perfil'])), 'senha' => null];
            $this->abrir('usuario');
        }
    }

    public function gerarSenha(): void
    {
        $this->formUsuario['senha'] = $this->senhaTemporaria();
    }

    public function salvarUsuario(): void
    {
        $editando = $this->formUsuario['editando'] ?? null;
        $outros = collect($this->usuarios)->pluck('usuario')->reject(fn ($usuario) => $usuario === $editando)->all();
        $this->formUsuario['usuario'] = Str::lower(trim((string) ($this->formUsuario['usuario'] ?? '')));
        $this->validate([
            'formUsuario.nome' => ['required', 'string', 'max:120'],
            'formUsuario.usuario' => ['required', 'regex:/^[a-z0-9._-]+$/', 'max:40', 'not_in:'.implode(',', $outros)],
            'formUsuario.email' => ['nullable', 'email', 'max:160'],
            'formUsuario.perfil' => ['required', 'in:'.implode(',', array_column($this->perfis, 'id'))],
        ], [
            'formUsuario.nome.required' => 'Informe o nome.',
            'formUsuario.usuario.required' => 'Informe o usuário de acesso.',
            'formUsuario.usuario.regex' => 'Use só letras minúsculas, números, ponto, hífen ou sublinhado.',
            'formUsuario.usuario.not_in' => 'Já existe alguém com esse usuário.',
            'formUsuario.email.email' => 'Confira o e-mail.',
            'formUsuario.perfil.required' => 'Escolha o perfil.',
            'formUsuario.perfil.in' => 'Escolha o perfil.',
        ]);

        $dados = array_intersect_key($this->formUsuario, array_flip(['usuario', 'nome', 'email', 'perfil']));
        // A conta da CITEC continua CITEC: é ela quem administra, não pode se trancar do lado de fora.
        if ($editando !== null && ($this->usuario($editando)['perfil'] ?? null) === 'citec') {
            $dados['perfil'] = 'citec';
        }
        if ($editando === null) {
            $this->usuarios[] = [...$dados, 'ativo' => true, 'acesso' => 'Nunca entrou'];
        } else {
            $this->usuarios = array_map(fn ($usuario) => $usuario['usuario'] === $editando ? [...$usuario, ...$dados] : $usuario, $this->usuarios);
        }
        $this->fecharPainel();
    }

    // O usuário da CITEC não se desativa (é quem administra).
    public function alternarAtivo(string $usuario): void
    {
        $this->usuarios = array_map(function ($dados) use ($usuario) {
            if ($dados['usuario'] === $usuario && $dados['perfil'] !== 'citec') {
                $dados['ativo'] = ! $dados['ativo'];
            }

            return $dados;
        }, $this->usuarios);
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
        if ($perfil && ! $perfil['travado']) {
            $this->formPerfil = ['editando' => $id, 'nome' => $perfil['nome'], 'cor' => $perfil['cor'], 'base' => '', 'permissoes' => $perfil['permissoes']];
            $this->abrir('perfil');
        }
    }

    public function duplicarPerfil(string $id): void
    {
        $perfil = $this->perfil($id);
        if ($perfil) {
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

    public function updatingFormPerfil(mixed $valor, string $chave): void
    {
        $this->permissoesAntes = $this->formPerfil['permissoes'] ?? [];
    }

    public function updatedFormPerfil(mixed $valor, string $chave): void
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

    public function usuariosDoPerfil(string $id): int
    {
        return collect($this->usuarios)->where('perfil', $id)->count();
    }

    public function perfil(string $id): ?array
    {
        return collect($this->perfis)->firstWhere('id', $id);
    }

    private function usuario(string $usuario): ?array
    {
        return collect($this->usuarios)->firstWhere('usuario', $usuario);
    }

    private function abrir(string $painel): void
    {
        $this->resetValidation();
        $this->painel = $painel;
    }

    // Sem letras que se confundem (l, 1, O, 0), para a CITEC ditar ou digitar sem erro.
    private function senhaTemporaria(): string
    {
        $letras = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';

        return implode('', array_map(fn () => $letras[random_int(0, strlen($letras) - 1)], range(1, 10)));
    }

    public function render(): View
    {
        // O menu lateral é o mesmo das áreas do quadro: leva ao semestre vigente.
        return view('livewire.usuarios-permissoes', [
            'quadro' => Quadro::vigenteOuCriar(),
            'quadros' => Quadro::recentesPrimeiro()->withCount('projetos')->get(),
        ])->title('Usuários e permissões · Projetos CITEC');
    }
}
