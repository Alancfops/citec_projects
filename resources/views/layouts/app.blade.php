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
    <link rel="icon" href="{{ asset('logo-cesmac-citec.svg') }}" type="image/svg+xml">
    <link rel="alternate icon" href="{{ asset('logo-cesmac-citec.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
  </head>

  <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    {{ $slot }}
    @include('partials.confirmacao')
    @livewireScripts
  </body>
</html>
