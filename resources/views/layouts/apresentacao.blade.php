<!DOCTYPE html>
{{-- Modo apresentação (TV): sem o menu e os botões do sistema. Tema próprio (chave "tema-apresentacao",
     separada da do sistema), escuro por padrão; aplicado antes do CSS para a TV não piscar no claro. --}}
<html lang="pt-BR" class="dark">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Apresentação CITEC' }}</title>
    <script data-tema>
      (() => {
        let salvo = null;
        try { salvo = localStorage.getItem('tema-apresentacao'); } catch (e) {}
        document.documentElement.classList.toggle('dark', salvo !== 'claro');
      })();
    </script>
    @include('partials.head-comum')
  </head>

  <body class="h-dvh overflow-hidden bg-slate-50 font-sans text-slate-900 antialiased">
    {{ $slot }}
    @livewireScripts
  </body>
</html>
