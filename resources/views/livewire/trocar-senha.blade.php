{{-- Primeiro acesso (App\Livewire\TrocarSenha): a pessoa entrou com a senha temporária e cria a própria. --}}
<x-tela-acesso saudacao="Bem-vindo! Falta só um passo.">
  <form id="cartao-trocar-senha" wire:submit="salvar" novalidate>
    <span class="sobretitulo">Primeiro acesso</span>
    <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Crie a sua senha</h2>
    <p class="mt-2 text-[0.8125rem] text-slate-600">
      Olá, <strong class="text-slate-900">{{ $usuario->nome }}</strong>! A senha que chegou no seu email era só para o primeiro acesso.
      Crie agora a sua, com pelo menos {{ \App\Models\Usuario::TAMANHO_MINIMO_SENHA }} caracteres.
    </p>

    @include('partials.campo-senha', ['id' => 'senha', 'modelo' => 'senha', 'autocomplete' => 'new-password', 'rotulo' => 'Senha nova'])
    @include('partials.campo-senha', ['id' => 'confirmar-senha', 'modelo' => 'senha_confirmation', 'autocomplete' => 'new-password', 'rotulo' => 'Digite a senha de novo'])

    <button type="submit" class="botao-acao mt-6 h-11 w-full cursor-pointer" wire:loading.attr="disabled">Salvar e continuar</button>
  </form>
  <form method="POST" action="{{ route('sair') }}" class="mt-4 text-center text-xs">
    @csrf
    <button type="submit" class="cursor-pointer font-bold text-slate-600 hover:text-slate-900">Não é você? Sair</button>
  </form>
</x-tela-acesso>
