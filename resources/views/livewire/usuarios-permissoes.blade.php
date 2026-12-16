@php
  use App\Support\Cores;
  use App\Support\PreviaAcessos;

  $proximo = \App\Models\Quadro::proximoSemestreSugerido();
  $semestreVigente = \App\Models\Quadro::semestrePara(today());
  $nomesPerfis = [...array_column($perfis, 'nome', 'id'), PreviaAcessos::PERSONALIZADO => 'Personalizado'];
  $coresPerfis = [...array_column($perfis, 'cor', 'id'), PreviaAcessos::PERSONALIZADO => 'cinza'];
  $ativos = collect($usuarios)->where('ativo', true)->count();
  $souCitec = (bool) auth()->user()?->ehCitec(); // só a CITEC mexe em conta CITEC e dá esse perfil
  $iniciais = fn (string $nome) => collect(preg_split('/\s+/', trim($nome)))->filter()->take(2)->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))->implode('');
@endphp
{{-- Usuários e permissões (ver App\Livewire\UsuariosPermissoes): mesma moldura das áreas do quadro.
     Aba Usuários: lista (linhas em grade no computador, cartões no celular) com perfil, situação e último
     acesso. Aba Perfis: os perfis em cartões com o que cada um pode fazer, e o montador de perfil numa
     janela. As contas são gravadas; os perfis ainda são a prévia (montar perfil não é gravado). --}}
<div class="flex min-h-dvh" x-data="{ menu: false, novoSemestre: false }" x-on:keydown.escape.window="menu = false; novoSemestre = false">
  @include('partials.menu-lateral', ['area' => 'usuarios'])

  <div class="flex min-w-0 flex-1 flex-col">
  <header class="border-b border-slate-200 bg-white">
    <div class="flex items-center justify-between gap-3 px-4 py-3 md:h-[5.5rem] md:px-8 md:py-0">
      <div class="flex min-w-0 items-center gap-2">
        <button type="button" x-on:click="menu = true" aria-controls="menu-lateral" aria-label="Abrir menu" class="botao-icone -ml-2 md:hidden">
          <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3.5 5.5h13M3.5 10h13M3.5 14.5h13"/></svg>
        </button>
        @include('partials.marca')
      </div>
      @include('partials.alternar-tema')
    </div>
  </header>

  <main class="mx-auto flex w-full max-w-[90rem] flex-1 flex-col px-4 pt-6 pb-12 md:px-8 md:pt-7">
    <div class="flex flex-wrap items-end justify-between gap-x-5 gap-y-3">
      <div>
        <span class="sobretitulo">Administração</span>
        <h1 class="mt-1 text-[1.75rem] leading-tight font-extrabold tracking-tight text-slate-900">Usuários e permissões</h1>
        <p class="mt-2 text-[0.8125rem] text-slate-600">
          <span class="tabular-nums">{{ count($usuarios) }}</span> {{ count($usuarios) === 1 ? 'usuário' : 'usuários' }}, <span class="tabular-nums">{{ $ativos }}</span> {{ $ativos === 1 ? 'ativo' : 'ativos' }}.
          Só a CITEC cadastra: não existe criar conta.
        </p>
      </div>
      @if ($aba === 'usuarios')
        <button type="button" wire:click="novoUsuario" class="botao-acao cursor-pointer py-2.5">
          <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
          Novo usuário
        </button>
      @else
        <button type="button" wire:click="novoPerfil" class="botao-acao cursor-pointer py-2.5">
          <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
          Novo perfil
        </button>
      @endif
    </div>

    <div role="tablist" aria-label="Usuários ou perfis" class="mt-6 flex gap-1 border-b border-slate-200">
      @foreach (['usuarios' => ['Usuários', count($usuarios)], 'perfis' => ['Perfis', count($perfis)]] as $chave => [$rotulo, $total])
        @php $ativa = $aba === $chave; @endphp
        <a href="{{ route('usuarios', $chave === 'perfis' ? ['aba' => 'perfis'] : []) }}" role="tab" id="aba-{{ $chave }}" aria-controls="painel-{{ $chave }}"
           aria-selected="{{ $ativa ? 'true' : 'false' }}" wire:click.prevent="mudarAba('{{ $chave }}')"
           class="-mb-px inline-flex h-11 items-center gap-2 border-b-2 px-3 text-sm font-bold focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary {{ $ativa ? 'border-primary text-primary-700' : 'border-transparent text-slate-600 hover:text-slate-900' }}">
          {{ $rotulo }}
          <span class="rounded bg-slate-100 px-1.5 text-xs text-slate-600 tabular-nums">{{ $total }}</span>
        </a>
      @endforeach
    </div>

    @if ($aba === 'usuarios')
      <section id="painel-usuarios" role="tabpanel" aria-labelledby="aba-usuarios" class="mt-5">
        @if ($avisoUsuarios !== '')
          <p id="aviso-usuarios" role="status" wire:key="aviso-{{ md5($avisoUsuarios) }}" class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700">{{ $avisoUsuarios }}</p>
        @endif
        <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
          {{-- Cabeçalho só no computador; no celular cada usuário é um cartão. --}}
          <div aria-hidden="true" class="hidden grid-cols-[minmax(0,2.2fr)_minmax(0,1fr)_minmax(0,1.3fr)_minmax(0,1fr)_minmax(0,1fr)_auto] gap-4 border-b border-slate-200 bg-slate-50 px-5 py-2.5 text-xs font-bold text-slate-600 md:grid">
            <span>Nome</span><span>Login</span><span>Perfil</span><span>Situação</span><span>Último acesso</span><span class="w-[15rem]"></span>
          </div>
          <ul id="lista-usuarios" class="divide-y divide-slate-200">
            @foreach ($usuarios as $usuario)
              @php $citec = $usuario['perfil'] === 'citec'; @endphp
              <li data-usuario="{{ $usuario['id'] }}" wire:key="usuario-{{ $usuario['id'] }}"
                  class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-3 gap-y-2 px-4 py-4 md:grid-cols-[minmax(0,2.2fr)_minmax(0,1fr)_minmax(0,1.3fr)_minmax(0,1fr)_minmax(0,1fr)_auto] md:items-center md:gap-4 md:px-5 md:py-3 {{ $usuario['ativo'] ? '' : 'bg-slate-50' }}">
                <div class="col-span-2 flex min-w-0 items-center gap-3 md:col-span-1">
                  <span aria-hidden="true" class="grid size-9 shrink-0 place-items-center rounded-full text-xs font-extrabold {{ $usuario['ativo'] ? 'bg-primary-100 text-primary-700' : 'bg-slate-100 text-slate-500' }}">{{ $iniciais($usuario['nome']) }}</span>
                  <div class="min-w-0">
                    <p class="truncate text-sm font-bold {{ $usuario['ativo'] ? 'text-slate-900' : 'text-slate-600' }}">{{ $usuario['nome'] }}@if ($usuario['eu'])<span class="ml-1.5 text-xs font-semibold text-slate-600">(você)</span>@endif</p>
                  </div>
                </div>
                {{-- Celular: email, perfil, situação e acesso numa linha que quebra; no computador, colunas da grade. --}}
                <div class="col-span-2 flex flex-wrap items-center gap-x-3 gap-y-1.5 md:contents">
                <p class="order-2 w-full min-w-0 truncate text-[0.8125rem] text-slate-700 md:order-none md:w-auto"><span class="sr-only">Login: </span>{{ $usuario['email'] }}</p>
                <p class="order-1 md:order-none">
                  <span class="sr-only">Perfil: </span>
                  <span class="inline-block rounded border px-1.5 py-0.5 text-xs font-bold {{ Cores::etiqueta($coresPerfis[$usuario['perfil']] ?? null) }}">{{ $nomesPerfis[$usuario['perfil']] ?? 'Sem perfil' }}</span>
                </p>
                <p class="order-3 flex items-center gap-1.5 text-[0.8125rem] md:order-none {{ $usuario['ativo'] ? 'text-slate-700' : 'text-slate-600' }}">
                  <span aria-hidden="true" class="size-1.5 rounded-full {{ $usuario['ativo'] ? 'bg-emerald-600' : 'bg-slate-400' }}"></span>
                  {{ $usuario['ativo'] ? 'Ativo' : 'Desativado' }}
                </p>
                <p class="order-4 w-full text-xs text-slate-600 md:order-none md:w-auto md:text-[0.8125rem]"><span class="md:sr-only">Último acesso: </span>{{ $usuario['acesso'] }}</p>
                </div>
                <div class="col-span-2 flex flex-wrap gap-2 md:col-span-1 md:w-[15rem] md:flex-nowrap md:justify-end">
                  @if (! $citec || $souCitec)
                  <button type="button" wire:click="editarUsuario({{ $usuario['id'] }})" class="botao-secundario h-8 cursor-pointer px-3 py-0 text-[0.8125rem]">
                    Editar<span class="sr-only"> {{ $usuario['nome'] }}</span>
                  </button>
                  @endif
                  @if ($citec || $usuario['eu'])
                    <span class="inline-flex h-8 items-center justify-center px-2 text-xs font-semibold text-slate-600 md:w-[5.75rem]" title="{{ $citec ? 'A conta da CITEC não pode ser desativada' : 'Você não pode desativar a sua própria conta' }}">{{ $citec ? 'Administra' : 'Você' }}</span>
                  @else
                    <button type="button" wire:click="alternarAtivo({{ $usuario['id'] }})" class="botao-texto h-8 cursor-pointer px-3 py-0 text-[0.8125rem] md:w-[5.75rem]">
                      {{ $usuario['ativo'] ? 'Desativar' : 'Reativar' }}<span class="sr-only"> {{ $usuario['nome'] }}</span>
                    </button>
                    {{-- Excluir: definitivo, sempre com a janela de confirmação do sistema (partials/confirmacao). --}}
                    <button type="button" wire:click="excluirUsuario({{ $usuario['id'] }})"
                            data-confirmar-titulo="Excluir usuário?" data-confirmar-botao="Excluir usuário" data-confirmar-perigo
                            data-confirmar="A conta de “{{ $usuario['nome'] }}” sai do sistema de vez e não dá para desfazer. Recados e confirmações que essa pessoa deixou continuam nos projetos, com o nome dela."
                            class="botao-perigo h-8">
                      Excluir<span class="sr-only"> {{ $usuario['nome'] }}</span>
                    </button>
                  @endif
                </div>
              </li>
            @endforeach
          </ul>
        </div>
      </section>
    @else
      <section id="painel-perfis" role="tabpanel" aria-labelledby="aba-perfis" class="mt-5">
        <p class="mb-4 max-w-2xl text-[0.8125rem] text-slate-600">
          Cada usuário tem um perfil, e o perfil diz o que ele pode fazer. Os cinco primeiros vêm prontos; a CITEC pode ajustá-los, duplicar ou montar um novo. Desenvolvedor e Cliente ficam como estão: eles vão ver só os projetos ligados a cada pessoa.
        </p>
        <ul id="lista-perfis" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          @foreach ($perfis as $perfil)
            @php $quantos = $this->usuariosDoPerfil($perfil['id']); @endphp
            <li data-perfil="{{ $perfil['id'] }}" wire:key="perfil-{{ $perfil['id'] }}" class="flex flex-col rounded-lg border border-slate-200 bg-white p-5">
              <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900">
                    <span aria-hidden="true" class="size-2.5 shrink-0 rounded-full {{ Cores::AMOSTRA[$perfil['cor']] ?? Cores::AMOSTRA['cinza'] }}"></span>
                    {{ $perfil['nome'] }}
                  </h2>
                  <p class="mt-0.5 text-xs text-slate-600"><span class="tabular-nums">{{ $quantos }}</span> {{ $quantos === 1 ? 'usuário' : 'usuários' }}</p>
                </div>
                @if ($perfil['travado'])
                  <span class="inline-flex shrink-0 items-center gap-1 rounded border px-1.5 py-0.5 text-xs font-bold {{ Cores::etiqueta('azul') }}">
                    <svg aria-hidden="true" class="size-3" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="7" width="10" height="7" rx="1.5"/><path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2"/></svg>
                    Acesso total
                  </span>
                @endif
              </div>

              @if ($perfil['travado'])
                <p class="mt-4 text-[0.8125rem] text-slate-700">Pode tudo no gerenciador e é o único que gerencia usuários e perfis. Não pode ser alterado, para a CITEC nunca perder o acesso.</p>
              @else
                @isset($perfil['escopo'])
                  <p class="mt-4 text-[0.8125rem] text-slate-700">{{ $perfil['escopo'] }}</p>
                @endisset
                <dl class="mt-4 flex flex-col gap-3">
                  @foreach (PreviaAcessos::resumo($perfil['permissoes']) as $area => $rotulos)
                    <div>
                      <dt class="text-xs font-bold text-slate-600">{{ $area }}</dt>
                      <dd class="mt-1 flex flex-wrap gap-1.5">
                        @foreach ($rotulos as $rotulo)
                          <span class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-700">{{ $rotulo }}</span>
                        @endforeach
                      </dd>
                    </div>
                  @endforeach
                </dl>
              @endif

              <div class="mt-auto flex flex-wrap gap-2 pt-5">
                @unless ($perfil['travado'] || isset($perfil['escopo']))
                  <button type="button" wire:click="editarPerfil('{{ $perfil['id'] }}')" class="botao-secundario h-8 cursor-pointer px-3 py-0 text-[0.8125rem]">Editar<span class="sr-only"> {{ $perfil['nome'] }}</span></button>
                @endunless
                @unless (isset($perfil['escopo']))
                  <button type="button" wire:click="duplicarPerfil('{{ $perfil['id'] }}')" class="botao-texto h-8 cursor-pointer px-3 py-0 text-[0.8125rem]">Duplicar<span class="sr-only"> {{ $perfil['nome'] }}</span></button>
                @endunless
                @if ($this->podeExcluir($perfil['id']))
                  <button type="button" wire:click="excluirPerfil('{{ $perfil['id'] }}')" class="botao-texto h-8 cursor-pointer px-3 py-0 text-[0.8125rem] text-red-700 hover:bg-red-50">Excluir<span class="sr-only"> {{ $perfil['nome'] }}</span></button>
                @endif
              </div>
            </li>
          @endforeach
        </ul>
      </section>
    @endif
  </main>
  </div>

  {{-- Janelas: novo/editar usuário e montar perfil. Fecham com ✕, Esc, Cancelar ou clique no fundo. --}}
  @if ($painel !== '')
    @php
      $usuarioNovo = $painel === 'usuario' && ($formUsuario['editando'] ?? null) === null;
      $perfilNovo = $painel === 'perfil' && ($formPerfil['editando'] ?? null) === null;
      $titulo = $painel === 'usuario' ? ($usuarioNovo ? 'Novo usuário' : 'Editar usuário') : ($perfilNovo ? 'Novo perfil' : 'Editar perfil');
    @endphp
    <div class="fixed inset-0 z-40 flex items-center justify-center p-4 sm:p-6" data-trava-rolagem wire:key="janela-{{ $painel }}"
         x-data x-init="$nextTick(() => ($el.querySelector('[aria-invalid=true]') ?? $el.querySelector('input:not([readonly])')).focus({ preventScroll: true }))"
         x-on:keydown.escape.window="$wire.fecharPainel()">
      <div class="absolute inset-0 bg-slate-950/50" wire:click="fecharPainel" aria-hidden="true"></div>
      <form role="dialog" aria-modal="true" aria-labelledby="janela-titulo" wire:submit="{{ $painel === 'usuario' ? 'salvarUsuario' : 'salvarPerfil' }}"
            class="relative flex max-h-[calc(100dvh-2rem)] w-full flex-col overflow-hidden rounded-lg border border-slate-200 bg-white shadow-[0_24px_64px_rgba(15,23,43,0.25)] {{ $painel === 'perfil' ? 'sm:max-w-2xl' : 'sm:max-w-xl' }}">
        <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 pt-5 pb-4 sm:px-7">
          <div>
            <span class="sobretitulo">{{ $painel === 'usuario' ? 'Acesso' : 'Permissões' }}</span>
            <h2 id="janela-titulo" class="mt-1 text-xl font-extrabold text-slate-900">{{ $titulo }}</h2>
          </div>
          <button type="button" wire:click="fecharPainel" aria-label="Fechar" class="botao-icone -mt-1 -mr-2">
            <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5 5 15"/></svg>
          </button>
        </div>

        <div class="overflow-y-auto overscroll-contain px-6 py-5 sm:px-7">
          @if ($painel === 'usuario')
            <div class="grid gap-4 sm:grid-cols-2">
              <div class="sm:col-span-2">
                <label for="usuario-nome" class="rotulo-campo mb-1.5">Nome</label>
                <input type="text" id="usuario-nome" wire:model="formUsuario.nome" autocomplete="off" @error('formUsuario.nome') aria-invalid="true" aria-describedby="usuario-nome-erro" @enderror class="campo @error('formUsuario.nome') campo-com-erro @enderror">
                @error('formUsuario.nome')<p id="usuario-nome-erro" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
              </div>
            </div>

            {{-- Acadêmica: entra pelo login acadêmico (SSO), com o usuário CESMAC ou a matrícula, e o email é só
                 contato. Externa (parcerias e a CITEC): entra com email e senha. --}}
            @php $academico = ($formUsuario['acesso'] ?? 'academico') === 'academico'; @endphp
            <fieldset class="mt-5" @error('formUsuario.acesso') aria-describedby="usuario-acesso-erro" @enderror>
              <legend class="rotulo-campo mb-1.5">Como a pessoa entra</legend>
              <div class="grid gap-2 sm:grid-cols-2">
                @foreach (['academico' => ['Acadêmico', 'Botão “Entrar com CESMAC”, com a conta CESMAC'], 'externo' => ['Externo', 'Email e senha (parcerias e a CITEC)']] as $valor => [$rotulo, $explica])
                  <label wire:key="acesso-{{ $valor }}" class="relative flex cursor-pointer gap-3 rounded-md border border-slate-200 px-3 py-2.5 hover:border-primary-300 has-checked:border-primary has-checked:bg-primary-50 has-focus-visible:outline-2 has-focus-visible:outline-primary">
                    <input type="radio" name="acesso" value="{{ $valor }}" wire:model.live="formUsuario.acesso" class="mt-1 accent-[var(--color-primary)]">
                    <span class="min-w-0">
                      <span class="block text-sm font-bold text-slate-900">{{ $rotulo }}</span>
                      <span class="mt-0.5 block text-xs text-slate-600">{{ $explica }}</span>
                    </span>
                  </label>
                @endforeach
              </div>
              @error('formUsuario.acesso')<p id="usuario-acesso-erro" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
            </fieldset>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
              @if ($academico)
                <div wire:key="campo-login-cesmac">
                  <label for="usuario-login-cesmac" class="rotulo-campo mb-1.5">Usuário CESMAC ou matrícula</label>
                  <input type="text" id="usuario-login-cesmac" wire:model="formUsuario.login_cesmac" autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="nome.sobrenome, 20261234 ou nome@cesmac.edu.br"
                         @error('formUsuario.login_cesmac') aria-invalid="true" aria-describedby="usuario-login-cesmac-erro" @enderror class="campo @error('formUsuario.login_cesmac') campo-com-erro @enderror">
                  @error('formUsuario.login_cesmac')<p id="usuario-login-cesmac-erro" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                  <p class="mt-1.5 text-xs text-slate-600">Matrícula, usuário ou e-mail @cesmac.edu.br: o mesmo que a pessoa usa no login da CESMAC.</p>
                </div>
              @endif
              <div wire:key="campo-email" class="{{ $academico ? '' : 'sm:col-span-2' }}">
                <label for="usuario-email" class="rotulo-campo mb-1.5">Email @if ($academico)<span class="font-normal text-slate-600">(opcional)</span>@endif</label>
                <input type="email" id="usuario-email" wire:model="formUsuario.email" autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="nome@exemplo.com"
                       @error('formUsuario.email') aria-invalid="true" aria-describedby="usuario-email-erro" @enderror class="campo @error('formUsuario.email') campo-com-erro @enderror">
                @error('formUsuario.email')<p id="usuario-email-erro" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                <p class="mt-1.5 text-xs text-slate-600">{{ $academico ? 'Só para contato.' : 'É com ele que a pessoa entra. Pode ser de qualquer domínio.' }}</p>
              </div>
            </div>

            @php $contaCitec = ($formUsuario['editando'] ?? null) !== null && (collect($usuarios)->firstWhere('id', $formUsuario['editando'])['perfil'] ?? null) === 'citec'; @endphp
            @if ($contaCitec)
              <p class="mt-5 text-[0.8125rem] text-slate-600">Perfil: <strong class="text-slate-900">CITEC</strong>. A conta da CITEC sempre tem acesso total, para ninguém ficar sem quem administre.</p>
            @else
            <fieldset class="mt-5" @error('formUsuario.perfil') aria-describedby="usuario-perfil-erro" @enderror>
              <legend class="rotulo-campo mb-1.5">Perfil</legend>
              <div class="grid gap-2 sm:grid-cols-2">
                {{-- Só os perfis prontos: os montados na aba Perfis ainda são prévia e não vão para uma conta. --}}
                @foreach (PreviaAcessos::perfisAtribuiveis() as $perfil)
                  <label wire:key="opcao-perfil-{{ $perfil['id'] }}" class="flex cursor-pointer gap-3 rounded-md border border-slate-200 px-3 py-2.5 hover:border-primary-300 has-checked:border-primary has-checked:bg-primary-50 has-focus-visible:outline-2 has-focus-visible:outline-primary">
                    <input type="radio" name="perfil" value="{{ $perfil['id'] }}" wire:model.live="formUsuario.perfil" class="mt-1 accent-[var(--color-primary)]">
                    <span class="min-w-0">
                      <span class="flex items-center gap-1.5 text-sm font-bold text-slate-900">
                        <span aria-hidden="true" class="size-2 rounded-full {{ Cores::AMOSTRA[$perfil['cor']] ?? Cores::AMOSTRA['cinza'] }}"></span>{{ $perfil['nome'] }}
                      </span>
                      <span class="mt-0.5 block text-xs text-slate-600">
                        @if ($perfil['travado'])
                          Acesso total
                        @elseif (isset($perfil['escopo']))
                          {{-- Poucas permissões: lista cada uma, e lembra que vai ficar só nos projetos da pessoa. --}}
                          {{ ucfirst(collect(PreviaAcessos::resumo($perfil['permissoes']))->flatten()->map(fn ($rotulo) => lcfirst($rotulo))->implode(' e ')) }}
                          · {{ lcfirst($perfil['escopo']) }}
                        @else
                          {{ collect(PreviaAcessos::resumo($perfil['permissoes']))->keys()->reject(fn ($area) => $area === PreviaAcessos::AREAS['gerais'])->implode(' e ') ?: 'Só observações e anexos' }}:
                          {{ count($perfil['permissoes']) }} {{ count($perfil['permissoes']) === 1 ? 'permissão' : 'permissões' }}
                        @endif
                      </span>
                    </span>
                  </label>
                @endforeach
                @php $ligadas = count($formUsuario['permissoes'] ?? []); @endphp
                <label wire:key="opcao-perfil-personalizado" class="flex cursor-pointer gap-3 rounded-md border border-slate-200 px-3 py-2.5 hover:border-primary-300 has-checked:border-primary has-checked:bg-primary-50 has-focus-visible:outline-2 has-focus-visible:outline-primary">
                  <input type="radio" name="perfil" value="{{ PreviaAcessos::PERSONALIZADO }}" wire:model.live="formUsuario.perfil" class="mt-1 accent-[var(--color-primary)]">
                  <span class="min-w-0">
                    <span class="flex items-center gap-1.5 text-sm font-bold text-slate-900">
                      <span aria-hidden="true" class="size-2 rounded-full {{ Cores::AMOSTRA['cinza'] }}"></span>Personalizado
                    </span>
                    <span class="mt-0.5 block text-xs text-slate-600">Só para este usuário: {{ $ligadas === 1 ? '1 permissão' : "{$ligadas} permissões" }}</span>
                  </span>
                </label>
              </div>
              @error('formUsuario.perfil')<p id="usuario-perfil-erro" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
            </fieldset>

            {{-- Personalizado: uma chave por permissão, todas desligadas no começo; as dependências se ajustam
                 sozinhas (ligar uma liga a que ela precisa, desligar desliga as que dependem dela). --}}
            @if (($formUsuario['perfil'] ?? '') === PreviaAcessos::PERSONALIZADO)
              <div id="chaves-usuario" class="mt-3 rounded-md border border-slate-200 bg-slate-50 p-4">
                <p class="text-[0.8125rem] text-slate-600">Escolha o que <strong class="text-slate-900">{{ \Illuminate\Support\Str::before(trim($formUsuario['nome'] ?? ''), ' ') ?: 'esta pessoa' }}</strong> pode fazer. Começa tudo desligado.</p>
                @error('formUsuario.permissoes')<p role="alert" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                <div class="mt-2 grid gap-x-6 sm:grid-cols-2 sm:items-start">
                  @foreach (['gerenciador' => ['gerenciador'], 'outras' => ['gerais']] as $coluna => $areas)
                    <div class="flex flex-col">
                      @foreach ($areas as $area)
                        <fieldset class="mt-3">
                          <legend class="text-[0.6875rem] font-extrabold tracking-wide text-slate-600 uppercase">{{ PreviaAcessos::AREAS[$area] }}</legend>
                          <div class="mt-1 divide-y divide-slate-200">
                            @foreach (PreviaAcessos::PERMISSOES as $chave => [$rotulo, $daArea, $depende])
                              @continue($daArea !== $area)
                              <label wire:key="chave-{{ $chave }}" class="relative flex cursor-pointer items-center justify-between gap-3 py-2">
                                <span class="text-[0.8125rem] leading-snug text-slate-800">
                                  {{ $rotulo }}
                                  @if ($depende)
                                    <span class="block text-[0.6875rem] text-slate-600">precisa de "{{ PreviaAcessos::PERMISSOES[$depende][0] }}"</span>
                                  @endif
                                </span>
                                <input type="checkbox" role="switch" value="{{ $chave }}" wire:model.live="formUsuario.permissoes" class="peer sr-only">
                                <span aria-hidden="true" class="relative h-5 w-9 shrink-0 rounded-full bg-slate-500 transition-colors peer-checked:bg-primary peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary after:absolute after:top-0.5 after:left-0.5 after:size-4 after:rounded-full after:bg-[#ffffff] after:shadow after:transition-transform peer-checked:after:translate-x-4"></span>
                              </label>
                            @endforeach
                          </div>
                        </fieldset>
                      @endforeach
                    </div>
                  @endforeach
                </div>
              </div>
            @endif
            @endif

            @if ($usuarioNovo && ! $academico)
              <p id="explica-senha" class="mt-5 rounded-md border border-slate-200 bg-slate-50 p-4 text-[0.8125rem] text-slate-700">
                Ao salvar, a pessoa recebe no email uma <strong class="text-slate-900">senha temporária</strong>, que vale por {{ \App\Models\Usuario::DIAS_SENHA_TEMPORARIA }} dias.
                No primeiro acesso, o sistema pede para ela criar a própria senha.
              </p>
            @endif
          @else
            <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_auto]">
              <div>
                <label for="perfil-nome" class="rotulo-campo mb-1.5">Nome do perfil</label>
                <input type="text" id="perfil-nome" wire:model="formPerfil.nome" autocomplete="off" placeholder="ex.: Estagiário de design"
                       @error('formPerfil.nome') aria-invalid="true" aria-describedby="perfil-nome-erro" @enderror class="campo @error('formPerfil.nome') campo-com-erro @enderror">
                @error('formPerfil.nome')<p id="perfil-nome-erro" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
              </div>
              <fieldset>
                <legend class="rotulo-campo mb-1.5">Cor da etiqueta</legend>
                <div class="flex h-[2.625rem] items-center gap-1.5">
                  @foreach (PreviaAcessos::CORES as $cor => $nomeCor)
                    <label class="relative grid size-8 cursor-pointer place-items-center rounded-full has-checked:ring-2 has-checked:ring-primary has-focus-visible:outline-2 has-focus-visible:outline-primary">
                      <input type="radio" name="cor" value="{{ $cor }}" wire:model.live="formPerfil.cor" class="sr-only">
                      <span aria-hidden="true" class="size-5 rounded-full {{ Cores::AMOSTRA[$cor] }}"></span>
                      <span class="sr-only">{{ $nomeCor }}</span>
                    </label>
                  @endforeach
                </div>
              </fieldset>
            </div>

            @if ($perfilNovo)
              <label for="perfil-base" class="rotulo-campo mt-4 mb-1.5">Começar a partir de</label>
              <select id="perfil-base" wire:model.live="formPerfil.base" class="campo">
                <option value="">Nenhum (marcar do zero)</option>
                @foreach ($perfis as $perfil)
                  <option value="{{ $perfil['id'] }}" wire:key="base-{{ $perfil['id'] }}">{{ $perfil['nome'] }}</option>
                @endforeach
              </select>
            @endif

            <div class="mt-5 flex items-baseline justify-between gap-3">
              <p class="rotulo-campo">O que este perfil pode fazer</p>
              <p class="text-xs text-slate-600 tabular-nums">{{ count($formPerfil['permissoes'] ?? []) }} de {{ count(PreviaAcessos::PERMISSOES) }}</p>
            </div>
            <p class="mt-1 text-xs text-slate-600">Algumas dependem de outras: marcar "Mudar etapas" marca junto "Ver o quadro", porque não dá para mexer no que não se vê.</p>
            @error('formPerfil.permissoes')<p role="alert" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror

            {{-- Gerenciador (a área com mais permissões) à esquerda; as outras empilhadas à direita. --}}
            <div id="permissoes-perfil" class="mt-3 grid gap-3 sm:grid-cols-2 sm:items-start">
              @foreach (['gerenciador' => ['gerenciador'], 'outras' => ['gerais']] as $coluna => $areas)
              <div class="flex flex-col gap-3">
              @foreach ($areas as $area)
                @php $rotuloArea = PreviaAcessos::AREAS[$area]; @endphp
                <fieldset class="rounded-md border border-slate-200 p-3">
                  <legend class="px-1 text-xs font-bold text-slate-600">{{ $rotuloArea }}</legend>
                  <div class="flex flex-col">
                    @foreach (PreviaAcessos::PERMISSOES as $chave => [$rotulo, $daArea, $depende])
                      @continue($daArea !== $area)
                      <label wire:key="permissao-{{ $chave }}" class="flex cursor-pointer items-start gap-2.5 rounded px-1 py-1.5 hover:bg-slate-50">
                        <input type="checkbox" value="{{ $chave }}" wire:model.live="formPerfil.permissoes" class="mt-0.5 size-4 shrink-0 accent-[var(--color-primary)]">
                        <span class="text-[0.8125rem] leading-snug text-slate-800">
                          {{ $rotulo }}
                          @if ($depende)
                            <span class="block text-[0.6875rem] text-slate-600">precisa de "{{ PreviaAcessos::PERMISSOES[$depende][0] }}"</span>
                          @endif
                        </span>
                      </label>
                    @endforeach
                  </div>
                </fieldset>
              @endforeach
              </div>
              @endforeach
            </div>
          @endif
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-slate-200 px-6 py-4 sm:flex-row sm:justify-end sm:px-7">
          <button type="button" wire:click="fecharPainel" class="botao-secundario cursor-pointer">Cancelar</button>
          <button type="submit" class="botao-acao cursor-pointer py-2.5">
            @if ($painel === 'usuario') {{ $usuarioNovo ? 'Criar usuário' : 'Salvar usuário' }} @else {{ $perfilNovo ? 'Criar perfil' : 'Salvar perfil' }} @endif
          </button>
        </div>
      </form>
    </div>
  @endif
</div>
