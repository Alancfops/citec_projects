{{-- Sem permissão (16/11/2026): a conta entrou, mas o perfil não libera esta parte. Quem vê alguma área volta
     para ela; quem não vê nenhuma (ex.: perfil ainda sem projetos ligados) só pode sair. --}}
@php
  $usuario = auth()->user();
  $temArea = $usuario && ($usuario->pode('ver_quadro') || $usuario->pode('ver_registro'));
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Sem acesso · Projetos CITEC</title>
    <script data-tema>
      (() => {
        let salvo = null;
        try { salvo = localStorage.getItem('tema'); } catch (e) {}
        const escuro = salvo ? salvo === 'escuro' : matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.classList.toggle('dark', escuro);
      })();
    </script>
    @include('partials.head-comum')
  </head>

  <body class="grid min-h-dvh place-items-center bg-slate-50 px-4 font-sans text-slate-900 antialiased">
    <main class="w-full max-w-[28rem] rounded-lg border border-slate-200 bg-white p-6 text-center shadow-[var(--shadow-cartao)] sm:p-8">
      <span class="sobretitulo">Sem acesso</span>
      <h1 class="mt-1 text-xl font-extrabold tracking-tight text-slate-900">
        {{ $temArea ? 'Seu perfil não libera esta parte' : 'Seu perfil ainda não libera nenhuma área' }}
      </h1>
      <p class="mt-2 text-sm text-slate-600">
        @if ($usuario)
          Você entrou como <strong class="font-semibold text-slate-900">{{ $usuario->nome }}</strong> ({{ $usuario->nomeDoPerfil() }}).
        @endif
        Fale com a equipe CITEC se precisar de mais acesso.
      </p>
      <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-center">
        @if ($temArea)
          <a href="{{ route('raiz') }}" class="botao-acao px-5 py-2.5">Voltar ao início</a>
        @endif
        @if ($usuario)
          <form method="POST" action="{{ route('sair') }}">
            @csrf
            <button type="submit" class="botao-secundario w-full cursor-pointer px-5 py-2.5">Sair</button>
          </form>
        @endif
      </div>
    </main>
  </body>
</html>
