{{-- Quando o projeto tem nome_app, o app é o título (cartão, linha da tabela, busca, Publicações) e o nome do
     projeto, que costuma ser o título longo do TCC, vem logo abaixo como descrição discreta: cor secundária,
     até 2 linhas e o texto inteiro no title. Fica dentro do link, então o nome acessível leva os dois
     ("App X — Nome do projeto"). Sem nome_app, nada: o nome do projeto já é o título. --}}
@if (filled($projeto->nome_app))
  <span data-nome-projeto title="{{ $projeto->nome }}" class="line-clamp-2 font-normal text-slate-600 {{ $classe ?? 'text-xs' }}"><span class="sr-only"> — </span>{{ $projeto->nome }}</span>
@endif
