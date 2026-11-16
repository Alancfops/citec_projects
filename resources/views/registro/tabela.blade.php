{{-- Registro em tabela: os concluídos do semestre, com a etapa do registro escolhida na própria linha
     (caixa no estilo das etapas; por isso a tabela não corta o que passa da borda).
     O nome abre o projeto no quadro de desenvolvimento. --}}
@php $colunasGrade = 'md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1.2fr)_11rem] md:gap-4 lg:grid-cols-[minmax(0,1fr)_13.75rem_16.25rem_11.875rem] lg:gap-0';
  $podeMover = Gate::allows('mudar_etapas_registro'); @endphp
<div id="tabela-registro" class="block px-4 pb-10 md:px-8">
  <div class="rounded-lg border border-slate-200 bg-white">
    <div class="hidden rounded-t-lg border-b border-slate-200 bg-slate-100 px-5 py-3 text-[0.6875rem] font-bold tracking-wide text-slate-600 uppercase md:grid {{ $colunasGrade }}">
      <span>Nome do projeto</span><span>Professor / Cliente</span><span>Dev(s)</span><span>Etapa do registro</span>
    </div>

    <div id="registro-linhas">
      @foreach ($projetos as $projeto)
        <div id="linha-registro-{{ $projeto->id }}" data-linha-registro wire:key="linha-registro-{{ $projeto->id }}"
             class="grid grid-cols-1 gap-y-1 border-b border-slate-200 px-4 py-3.5 text-sm last:border-b-0 md:items-center md:px-5 {{ $colunasGrade }}">
          <span class="min-w-0 lg:pr-4">
            <a href="{{ route('quadros.registro', ['quadro' => $projeto->quadro_id, ...$filtros, 'projeto' => $projeto->id]) }}" wire:click.prevent="abrir({{ $projeto->id }})"
               class="line-clamp-2 rounded font-semibold text-primary hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary md:block md:truncate">{{ $projeto->nome }}</a>
            @include('projetos.selo-origem', ['projeto' => $projeto])
          </span>
          <span class="text-slate-600 md:truncate lg:pr-4">
            <span class="md:hidden">Prof.: </span>@include('partials.valor', ['valor' => $projeto->professor_cliente])
          </span>
          <span class="text-slate-600 md:truncate lg:pr-4">
            <span class="md:hidden">Dev: </span>@include('partials.valor', ['valor' => $projeto->devs_texto])
          </span>
          <span class="mt-2 md:mt-0">
            @if ($podeMover)
              @include('partials.seletor-lista', [
                'id' => "etapa-registro-{$projeto->id}",
                'rotulo' => "Etapa do registro de {$projeto->nome}",
                'opcoes' => collect(\App\Models\Projeto::ROTULOS_ETAPA_REGISTRO)->values()->mapWithKeys(fn ($rotulo, $i) => [\App\Models\Projeto::ETAPAS_REGISTRO[$i] => ($i + 1).". {$rotulo}"])->all(),
                'atual' => $projeto->etapaRegistro(),
                'acao' => fn ($valor) => "moverRegistro({$projeto->id}, '{$valor}')",
                'confirmar' => ['registrado' => ['titulo' => 'Marcar como registrado?', 'botao' => 'Marcar como registrado',
                  'mensagem' => "\u{201C}{$projeto->nome}\u{201D} vai para a última etapa do registro, Registrado."]],
                'paraCima' => $loop->remaining < 2 && $loop->count > 3,
                'classe' => 'h-8 rounded-md border px-2.5 text-[0.8125rem] font-semibold '.\App\Support\Cores::etapaRegistro($projeto->etapaRegistro()),
              ])
            @else
              <span class="inline-flex h-8 items-center rounded-md border px-2.5 text-[0.8125rem] font-semibold {{ \App\Support\Cores::etapaRegistro($projeto->etapaRegistro()) }}">
                {{ $projeto->rotuloEtapaRegistro() }}
              </span>
            @endif
          </span>
        </div>
      @endforeach
    </div>

    @if ($projetos->isEmpty())
      <div id="registro-vazio" class="px-6 py-12 text-center">
        @if ($q !== '' || $etapa !== '')
          <p class="text-slate-600">Nenhum projeto encontrado com esses filtros.</p>
          <a href="{{ route('quadros.registro', $quadro) }}" class="mt-2 inline-block text-sm font-semibold text-primary underline">Limpar filtros</a>
        @else
          <p class="text-slate-600">Nenhum projeto concluído neste semestre ainda.</p>
          <p class="mt-1 text-sm text-slate-500">Quando um projeto chega em Concluído no desenvolvimento, ele aparece aqui.</p>
        @endif
      </div>
    @endif
  </div>
</div>
