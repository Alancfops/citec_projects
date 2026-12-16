{{-- Nome curto do app, como subtítulo discreto sob o nome do projeto (cartão, linha da tabela, busca).
     Uma linha só, com "…" e o texto inteiro no title; o ícone de celular diz que é o app sem gastar
     espaço com rótulo (o "App:" fica para leitores de tela). Nada quando o projeto não tem app. --}}
@if (filled($projeto->nome_app))
  <span data-nome-app title="App: {{ $projeto->nome_app }}"
        class="flex min-w-0 items-center gap-1 text-slate-600 {{ $classe ?? 'text-xs' }}">
    <svg aria-hidden="true" class="size-[1.1em] shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><rect x="4" y="1.5" width="8" height="13" rx="1.8"/><path d="M7 12.25h2" stroke-linecap="round"/></svg>
    <span class="sr-only">App: </span><span class="min-w-0 truncate font-semibold">{{ $projeto->nome_app }}</span>
  </span>
@endif
