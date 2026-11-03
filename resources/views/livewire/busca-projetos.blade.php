{{-- Conteúdo do painel de busca geral (o painel em si, com título e ✕, fica no quadro: quadro/busca).
     Resultados na hora, enquanto digita; sem termo, lista o alcance escolhido. --}}
@php
  $segmento = 'flex h-8 flex-1 items-center justify-center rounded px-3 text-xs font-semibold whitespace-nowrap text-slate-600 peer-not-checked:hover:bg-slate-100 peer-checked:bg-primary-100 peer-checked:text-primary-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-1 peer-focus-visible:outline-primary';
  $termo = trim($q);
  $registro = $this->noRegistro();
  $rota = $registro ? 'quadros.registro' : 'quadros.show';
@endphp
<div>
  <form method="get" action="{{ route($rota, $quadro) }}" role="search" wire:submit="$refresh">
    <input type="hidden" name="painel" value="busca">
    <label for="busca" class="sr-only">Buscar projetos</label>
    <div class="flex h-12 items-center gap-2.5 rounded-lg border border-primary bg-white pr-2 pl-3.5 text-primary ring-3 ring-primary-100">
      <svg aria-hidden="true" class="size-[1.125rem] shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="9" cy="9" r="5.5"/><path d="m13.2 13.2 3.3 3.3"/></svg>
      <input type="search" id="busca" name="busca" value="{{ $q }}" wire:model.live.debounce.300ms="q" placeholder="Projeto, professor ou dev"
             autocomplete="off" autofocus
             class="h-full min-w-0 flex-1 border-0 bg-transparent text-[0.9375rem] text-slate-900 placeholder:text-slate-500 focus:outline-none">
    </div>

    <div class="mt-4 flex flex-col gap-3 border-b border-slate-200 pb-5">
      <fieldset id="escopo" class="flex gap-0.5 rounded-md border border-slate-200 bg-white p-0.5 sm:self-start">
        <legend class="sr-only">Onde buscar</legend>
        @foreach (['semestre' => "Semestre {$quadro}", 'todos' => 'Todos os semestres'] as $valor => $rotulo)
          <label class="relative flex flex-1 cursor-pointer">
            <input type="radio" name="busca_escopo" value="{{ $valor }}" wire:model.live="escopo" @checked($escopo === $valor) class="peer sr-only">
            <span class="{{ $segmento }}">{{ $rotulo }}</span>
          </label>
        @endforeach
      </fieldset>

      {{-- No registro todos são concluídos: o filtro de status não faz sentido. --}}
      @unless ($registro)
      <fieldset class="flex flex-wrap gap-1.5">
        <legend class="sr-only">Filtrar por status</legend>
        @foreach (['' => 'Todos'] + \App\Models\Projeto::ROTULOS_STATUS as $valor => $rotulo)
          <label class="relative shrink-0">
            <input type="radio" name="busca_status" value="{{ $valor }}" wire:model.live="status" @checked($status === (string) $valor) class="peer sr-only">
            <span class="inline-flex h-7 cursor-pointer items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-600 peer-not-checked:hover:border-primary-300 peer-checked:border-transparent peer-checked:bg-primary-100 peer-checked:text-primary-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary">
              {{ $rotulo }}
            </span>
          </label>
        @endforeach
      </fieldset>
      @endunless
    </div>
  </form>

  <div id="resultados-busca" tabindex="-1" class="block scroll-mt-4 focus:outline-none"
       x-data x-on:pagina-busca-trocada.window="$nextTick(() => { $el.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); $el.focus({ preventScroll: true }) })">
    <div class="mt-5 mb-2.5 flex items-center justify-between gap-3 text-xs text-slate-600">
      <span>
        @if ($termo !== '')
          Resultados para <strong class="text-slate-900">“{{ $termo }}”</strong>
        @else
          {{ $registro ? 'No registro' : 'Projetos' }} {{ $escopo === 'semestre' ? "do semestre {$quadro}" : 'de todos os semestres' }}
        @endif
      </span>
      <strong id="total-busca" class="grid h-6 min-w-6 place-items-center rounded-md bg-primary-100 px-1.5 text-primary-700 tabular-nums">{{ $projetos->total() }}</strong>
    </div>

    @if ($projetos->isEmpty())
      <div id="sem-resultados" class="flex min-h-56 flex-col items-center justify-center gap-2 text-center text-sm text-slate-600">
        <svg aria-hidden="true" class="size-6 text-primary" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="9" cy="9" r="5.5"/><path d="m13.2 13.2 3.3 3.3"/></svg>
        <strong class="text-[0.9375rem] text-slate-900">Nenhum projeto encontrado</strong>
        <span>
          @if ($termo !== '')
            Nada para <strong class="text-slate-900">“{{ $termo }}”</strong>{{ $status !== '' ? ' com esse status' : '' }}.
          @else
            Tente outro alcance ou outro status.
          @endif
        </span>
        @if ($status !== '' && ! $registro)
          <a href="{{ route('quadros.show', ['quadro' => $quadro, 'painel' => 'busca', 'busca' => $q, 'busca_escopo' => $escopo === 'todos' ? null : $escopo]) }}"
             wire:click.prevent="$set('status', '')" class="font-semibold text-primary underline">Buscar em todos os status</a>
        @endif
      </div>
    @else
      <ul id="resultados" class="flex flex-col gap-2">
        @foreach ($projetos as $projeto)
          <li wire:key="resultado-{{ $projeto->id }}">
            <a href="{{ $registro ? route('quadros.registro', ['quadro' => $projeto->quadro_id, 'q' => $projeto->nome]) : route('quadros.show', ['quadro' => $projeto->quadro, 'projeto' => $projeto->id]) }}" wire:click.prevent="abrir({{ $projeto->id }})"
               class="group flex items-center gap-3 rounded-lg border border-slate-200 bg-white px-4 py-3 hover:border-primary hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
              <span class="flex min-w-0 flex-1 flex-col gap-1">
                <strong class="line-clamp-2 text-sm leading-snug text-slate-900">{{ $projeto->nome }}</strong>
                <small class="truncate text-xs text-slate-600">
                  {{ collect([$projeto->professor_cliente, filled($projeto->devs_texto) ? "Dev: {$projeto->devs_texto}" : null])->filter()->implode(' · ') ?: 'Sem professor nem dev' }}
                </small>
                <span class="self-start">@include('projetos.selo-origem', ['projeto' => $projeto])</span>
              </span>
              <span class="flex shrink-0 flex-col items-end gap-1.5">
                <small class="text-xs text-slate-600"><span class="sr-only">Semestre </span><span class="semestre tabular-nums">{{ $projeto->quadro->semestre }}</span></small>
                @if ($registro)
                  <span class="rounded border px-1.5 text-[0.6875rem] font-bold {{ \App\Support\Cores::etapaRegistro($projeto->etapaRegistro()) }}">{{ $projeto->rotuloEtapaRegistro() }}</span>
                @else
                  @include('projetos.pilula-status', ['projeto' => $projeto])
                @endif
              </span>
              <svg aria-hidden="true" class="hidden size-4 shrink-0 text-slate-500 sm:block" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 3.5 4.5 4.5L6 12.5"/></svg>
            </a>
          </li>
        @endforeach
      </ul>

      @include('partials.paginacao', ['paginador' => $projetos])
    @endif
  </div>
</div>
