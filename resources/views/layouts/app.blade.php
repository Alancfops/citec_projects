<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Projetos CITEC' }}</title>
    {{-- Tema antes de qualquer CSS, para a página não piscar no claro: a escolha salva ou, sem ela, o do sistema. --}}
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

  <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    {{ $slot }}
    @include('partials.confirmacao')
    @livewireScripts
  </body>
</html>
