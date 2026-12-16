{{-- Tela de login (App\Livewire\Entrar). "Esqueceu a senha?" troca o conteúdo do cartão: email → código →
     senha nova. Mensagens em português simples: quem usa não é da área de tecnologia. --}}
@php
  $saudacoes = ['entrar' => 'Oi! Que bom te ver.', 'esqueci' => 'Acontece! Vamos resolver.', 'codigo' => 'Dá uma olhada no seu email.', 'nova-senha' => 'Agora é só criar a senha nova.'];
  $erro = fn (string $campo) => $errors->has($campo) ? 'aria-invalid=true aria-describedby='.$campo.'-erro' : '';
@endphp
<x-tela-acesso :saudacao="$saudacoes[$etapa] ?? $saudacoes['entrar']" :saudacoes="$saudacoes">
  {{-- Na etapa "entrar" o aviso só vem da sessão, e todos são de algo que deu errado (conta desativada,
       login CESMAC recusado ou fora do ar): parece erro e o Cesmaquinho põe as mãos na cintura. --}}
  @if ($aviso !== '' && $etapa === 'entrar')
    <p id="aviso-acesso" role="alert" x-init="$dispatch('login-erro')"
       class="mb-5 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.8125rem] font-semibold text-red-700">{{ $aviso }}</p>
  @endif

  @if ($etapa === 'entrar')
    <form id="cartao-login" wire:submit="entrar" novalidate>
      <span class="sobretitulo">Parceiros e equipe CITEC</span>
      <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Entrar</h2>

      <label for="email" class="rotulo-campo mt-5 mb-1.5">Email</label>
      <input type="email" id="email" wire:model="email" autocomplete="username" autocapitalize="none" spellcheck="false" inputmode="email"
             placeholder="nome@exemplo.com" data-fala="Oi! Qual é o seu email?" {!! $erro('email') !!} class="campo">
      @error('email')<p id="email-erro" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror

      @include('partials.campo-senha', ['id' => 'senha', 'modelo' => 'senha', 'autocomplete' => 'current-password', 'rotulo' => 'Senha'])

      <button type="submit" class="botao-acao mt-6 h-11 w-full cursor-pointer" wire:loading.attr="disabled">Entrar</button>
      <p class="mt-4 text-center text-xs text-slate-600">
        <button type="button" wire:click="esqueciSenha" class="cursor-pointer font-bold text-primary underline-offset-2 hover:underline">Esqueceu a senha?</button>
      </p>
    </form>

    {{-- Login acadêmico: o SSO da instituição, para quem é da CESMAC. Navegação comum (sai do site), sem wire:navigate.
         Aparece sempre, mesmo sem SSO_CESMAC_CLIENT_ID: sem configuração o clique volta aqui com o aviso de indisponível. --}}
    <div class="my-5 flex items-center gap-3 text-xs font-semibold text-slate-600" aria-hidden="true">
      <span class="h-px flex-1 bg-slate-200"></span>ou<span class="h-px flex-1 bg-slate-200"></span>
    </div>
    <a id="entrar-cesmac" href="{{ route('login.cesmac') }}"
       x-bind:href="$wire.lembrar ? @js(route('login.cesmac', ['lembrar' => 1])) : @js(route('login.cesmac'))" data-fala="Use o mesmo login da CESMAC."
       class="botao-secundario botao-cesmac h-11 w-full">
      {{-- Ícone do moodboard do Citec HUB (77×90). Decorativo: o texto do botão já diz tudo. --}}
      <img src="{{ asset('icone-login-academico.png') }}" alt="" aria-hidden="true" width="77" height="90" class="h-5 w-auto shrink-0">
      Entrar com CESMAC
    </a>

    {{-- Fora dos dois jeitos de entrar, embaixo deles, para valer para ambos: no email e senha vai pelo
         wire:model; no CESMAC, o botão acima leva ?lembrar=1 enquanto a caixa estiver marcada. --}}
    @include('partials.lembrar-de-mim', ['explica' => 'Vale para email e senha e para o login CESMAC. Não marque em computador compartilhado.'])

  @elseif ($etapa === 'esqueci')
    <form id="cartao-esqueci" wire:submit="enviarCodigo" novalidate>
      <span class="sobretitulo">Esqueceu a senha?</span>
      <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Criar nova senha</h2>
      <p class="mt-2 text-[0.8125rem] text-slate-600">Digite o email com que você entra. Vamos mandar um código de 6 números para você criar uma senha nova.</p>

      <label for="email" class="rotulo-campo mt-5 mb-1.5">Email</label>
      <input type="email" id="email" wire:model="email" autocomplete="username" autocapitalize="none" spellcheck="false" inputmode="email"
             placeholder="nome@exemplo.com" data-fala="É o mesmo email do login." {!! $erro('email') !!} class="campo">
      @error('email')<p id="email-erro" role="alert" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror

      <button type="submit" class="botao-acao mt-6 h-11 w-full cursor-pointer" wire:loading.attr="disabled">Mandar código</button>
      <p class="mt-4 text-center text-xs"><button type="button" wire:click="voltar" class="cursor-pointer font-bold text-slate-600 hover:text-slate-900">Voltar para o login</button></p>
    </form>

  @elseif ($etapa === 'codigo')
    <form id="cartao-codigo" wire:submit="conferirCodigo" novalidate>
      <span class="sobretitulo">Esqueceu a senha?</span>
      <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Digite o código</h2>
      @if ($aviso !== '')
        <p id="aviso-acesso" role="status" class="mt-2 text-[0.8125rem] text-slate-600">{{ $aviso }}</p>
      @endif
      <p class="mt-1 text-[0.8125rem] font-semibold break-all text-slate-900">{{ $email }}</p>

      <label for="codigo" class="rotulo-campo mt-5 mb-1.5">Código</label>
      <input type="text" id="codigo" wire:model="codigo" inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="000000"
             data-fala="São 6 números, estão no email." {!! $erro('codigo') !!} class="campo text-center font-mono text-xl tracking-[0.4em]">
      @error('codigo')<p id="codigo-erro" role="alert" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror

      <button type="submit" class="botao-acao mt-6 h-11 w-full cursor-pointer" wire:loading.attr="disabled">Continuar</button>
      <div class="mt-4 flex items-center justify-between gap-3 text-xs">
        <button type="button" wire:click="voltar" class="cursor-pointer font-bold text-slate-600 hover:text-slate-900">Voltar para o login</button>
        <button type="button" wire:click="enviarCodigo" class="cursor-pointer font-bold text-primary underline-offset-2 hover:underline">Mandar outro código</button>
      </div>
    </form>

  @else
    <form id="cartao-nova-senha" wire:submit="salvarNovaSenha" novalidate>
      <span class="sobretitulo">Esqueceu a senha?</span>
      <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Crie a senha nova</h2>
      <p class="mt-2 text-[0.8125rem] text-slate-600">Use pelo menos {{ \App\Models\Usuario::TAMANHO_MINIMO_SENHA }} caracteres. Depois de salvar, você já entra no sistema.</p>
      @error('codigo')<p id="codigo-erro" role="alert" class="mt-3 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror

      @include('partials.campo-senha', ['id' => 'nova-senha', 'modelo' => 'novaSenha', 'autocomplete' => 'new-password', 'rotulo' => 'Senha nova', 'requisitos' => true])
      @include('partials.campo-senha', ['id' => 'confirmar-senha', 'modelo' => 'novaSenha_confirmation', 'autocomplete' => 'new-password', 'rotulo' => 'Digite a senha de novo'])

      @include('partials.lembrar-de-mim', ['explica' => 'Não marque em computador compartilhado.'])

      <button type="submit" class="botao-acao mt-6 h-11 w-full cursor-pointer" wire:loading.attr="disabled">Salvar e entrar</button>
    </form>
  @endif
</x-tela-acesso>
