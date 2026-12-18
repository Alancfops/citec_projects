<a href="{{ route('quadros.show', ['quadro' => $quadro, ...$filtros, 'projeto' => $projeto->id]) }}" id="linha-projeto-{{ $projeto->id }}"
   wire:key="linha-{{ $projeto->id }}" wire:click.prevent="abrir({{ $projeto->id }})"
   class="grid grid-cols-[1fr_auto] gap-x-3 gap-y-1 border-b border-slate-200 bg-white px-4 py-3.5 text-sm last:border-b-0 hover:bg-primary-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1.2fr)_9rem] md:items-center md:gap-4 md:px-5 lg:grid-cols-[minmax(0,1fr)_13.75rem_16.25rem_10rem] lg:gap-0">
  <span class="col-start-1 min-w-0 lg:pr-4">
    <span class="line-clamp-2 font-semibold text-primary md:block md:truncate">{{ $projeto->nome_app ?: $projeto->nome }}</span>
    @include('projetos.descricao-projeto', ['projeto' => $projeto, 'classe' => 'mt-0.5 text-xs leading-snug'])
    @include('projetos.selo-origem', ['projeto' => $projeto])
  </span>
  <span class="col-start-1 row-start-2 text-slate-600 md:col-start-2 md:row-start-1 md:truncate lg:pr-4">
    <span class="md:hidden">Prof.: </span>@include('partials.valor', ['valor' => $projeto->professores_texto])
  </span>
  <span class="col-start-1 row-start-3 text-slate-600 md:col-start-3 md:row-start-1 md:truncate lg:pr-4">
    <span class="md:hidden">Dev: </span>@include('partials.valor', ['valor' => $projeto->devs_texto])
  </span>
  <span class="col-start-2 row-span-3 row-start-1 self-start md:col-start-4 md:row-span-1 md:self-center">
    @include('projetos.pilula-status', ['projeto' => $projeto])
  </span>
</a>
