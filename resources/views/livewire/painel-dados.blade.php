@php
  // O menu lateral é o mesmo das outras áreas (leva ao semestre vigente). App\Livewire\PainelDados ainda não
  // manda $quadro/$quadros, então saem daqui, como em usuarios-permissoes ($proximo, $semestreVigente).
  $quadro = \App\Models\Quadro::vigenteOuCriar();
  $quadros = \App\Models\Quadro::doMenu(auth()->user(), $quadro);
  $proximo = \App\Models\Quadro::proximoSemestreSugerido();
  $semestreVigente = \App\Models\Quadro::semestrePara(today());

  $registro = $numeros['registro'];
  $vazio = $numeros['total'] === 0;
  $escopo = $semestreFiltrado ? "Semestre {$semestreFiltrado}" : 'Todos os semestres';

  // Cores por nome (resources/js/graficos.js lê os nomes nas amostras #cores-graficos). A da situação segue
  // a prévia aprovada; o cinza marca "Outros" e "Não informada".
  $corStatus = ['em_andamento' => 'primaria', 'concluido' => 'verde', 'nao_finalizado' => 'cinza', 'nao_iniciado' => 'amarelo'];
  $amostra = ['primaria' => 'bg-primary', 'verde' => 'bg-emerald-600', 'cinza' => 'bg-slate-500', 'amarelo' => 'bg-accent'];
  $resumo = fn (array $linhas, string $rotulo = 'rotulo', string $valor = 'total', string $sufixo = '') => collect($linhas)->map(fn ($linha) => "{$linha[$rotulo]}: {$linha[$valor]}{$sufixo}")->implode('; ');

  $graficos = [
    'status' => [
      'tipo' => 'rosca', 'rotulos' => array_column($numeros['status'], 'rotulo'),
      'series' => [['rotulo' => 'Projetos', 'valores' => array_column($numeros['status'], 'total'), 'cores' => array_map(fn ($linha) => $corStatus[$linha['chave']], $numeros['status'])]],
    ],
    'areas' => [
      'tipo' => 'barras', 'horizontal' => true, 'rotulos' => array_column($numeros['areas'], 'rotulo'),
      'series' => [['rotulo' => 'Projetos', 'valores' => array_column($numeros['areas'], 'total'), 'cores' => array_map(fn ($linha) => $linha['outros'] ? 'cinza' : 'primaria', $numeros['areas'])]],
    ],
    'semestres' => [
      'tipo' => 'barras', 'rotulos' => array_column($numeros['porSemestre'], 'semestre'),
      'series' => [
        ['rotulo' => 'Projetos', 'valores' => array_column($numeros['porSemestre'], 'total'), 'cor' => 'primaria'],
        ['rotulo' => 'Concluídos', 'valores' => array_column($numeros['porSemestre'], 'concluidos'), 'cor' => 'verde'],
      ],
    ],
    'finalidades' => [
      'tipo' => 'barras', 'rotulos' => array_column($numeros['finalidades'], 'rotulo'),
      'series' => [['rotulo' => 'Projetos', 'valores' => array_column($numeros['finalidades'], 'total'), 'cores' => array_map(fn ($linha) => $linha['chave'] === \App\Models\Projeto::FILTRO_SEM_FINALIDADE ? 'cinza' : 'primaria', $numeros['finalidades'])]],
    ],
    'taxa' => [
      'tipo' => 'linha', 'percentual' => true, 'rotulos' => array_column($numeros['taxaConclusao'], 'semestre'),
      'series' => [['rotulo' => 'Taxa de conclusão', 'valores' => array_column($numeros['taxaConclusao'], 'percentual'), 'cor' => 'primaria']],
    ],
  ];
  $maiorFase = max(1, ...array_column($registro['fases'], 'total'));
  $cartao = 'min-w-0 rounded-lg border border-slate-200 bg-white p-4 shadow-[var(--shadow-cartao)] sm:p-5';
@endphp
{{-- Painel de dados (rascunho de 24/11/2026, ver App\Livewire\PainelDados): os números do sistema para o chefe,
     a coordenação e parceiros. Quatro cartões de resumo e seis gráficos (Chart.js, resources/js/graficos.js;
     o caminho do registro é HTML). O filtro de semestre fica na URL. Celular: cartões 2 por linha, gráficos
     em uma coluna; computador: 4 cartões e gráficos 2 a 2. --}}
<div class="flex min-h-dvh" x-data="{ menu: false, novoSemestre: false }" x-on:keydown.escape.window="menu = false; novoSemestre = false">
  @include('partials.menu-lateral', ['area' => 'painel'])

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

  {{-- Amostras das cores dos gráficos: o JS lê o valor calculado, que já vem trocado no tema escuro. --}}
  <div id="cores-graficos" hidden aria-hidden="true">
    @foreach ($amostra as $nome => $classe)
      <span data-cor="{{ $nome }}" class="{{ $classe }}"></span>
    @endforeach
    <span data-cor="cartao" class="bg-white"></span>
    <span data-cor="texto" class="text-slate-600"></span>
    <span data-cor="borda" class="border-t border-slate-200"></span>
  </div>

  <main id="painel-dados" class="mx-auto flex w-full max-w-[90rem] flex-1 flex-col px-4 pt-6 pb-12 md:px-8 md:pt-7">
    <div class="flex flex-wrap items-end justify-between gap-x-5 gap-y-3">
      <div>
        <h1 class="text-[1.75rem] leading-tight font-extrabold tracking-tight text-slate-900">Painel de dados</h1>
        <p class="mt-1 text-[0.8125rem] text-slate-600">Números dos projetos da CITEC</p>
      </div>
      {{-- Lista de seleção do sistema (partials/seletor-lista), não o <select> nativo; $set grava na URL
           (#[Url]) e a volta do servidor troca o wire:key dos gráficos, que se redesenham. --}}
      <div class="w-full sm:w-56">
        <label for="filtro-semestre" class="sr-only">Semestre</label>
        @include('partials.seletor-lista', [
          'id' => 'filtro-semestre', 'rotulo' => 'Semestre',
          'opcoes' => ['' => 'Todos os semestres'] + collect($semestres)->mapWithKeys(fn ($opcao) => [$opcao['id'] => $opcao['semestre'].($opcao['vigente'] ? ' (vigente)' : '')])->all(),
          'atual' => $semestreFiltrado ? $semestre : '',
          'acao' => fn ($valor) => "\$set('semestre', '{$valor}')",
          'vazioEscolhido' => true,
          'classe' => 'campo py-2 font-semibold',
        ])
      </div>
    </div>

    @if ($vazio)
      <section id="painel-vazio" class="mt-6 flex flex-col items-center rounded-lg border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
        <svg aria-hidden="true" class="size-10 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h16M7 16V11M12 16V7M17 16v-3"/></svg>
        <h2 class="mt-3 text-base font-extrabold text-slate-900">{{ $semestreFiltrado ? "Nenhum projeto em {$semestreFiltrado}" : 'Nenhum projeto cadastrado ainda' }}</h2>
        <p class="mt-1 max-w-sm text-[0.8125rem] text-slate-600">
          {{ $semestreFiltrado ? 'Os gráficos aparecem quando o semestre tiver projetos.' : 'Os gráficos aparecem quando o primeiro projeto for cadastrado no quadro.' }}
        </p>
        @if ($semestreFiltrado)
          <a href="{{ route('painel-dados') }}" wire:click.prevent="$set('semestre', '')" class="botao-secundario mt-5">Ver todos os semestres</a>
        @endif
      </section>
    @else
      <section aria-label="Resumo" class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
          ['Projetos', $numeros['total'], $semestreFiltrado ? "em {$semestreFiltrado}" : 'em '.$numeros['semestres'].' '.($numeros['semestres'] === 1 ? 'semestre' : 'semestres'), 'border-t-primary'],
          ['Concluídos', $numeros['concluidos'], $numeros['percentualConcluidos'].'% do total', 'border-t-emerald-600'],
          ['Aguardando registro', $registro['aguardando'], 'enviados ao INPI ou em preparo', 'border-t-accent'],
          ['Registrados no INPI', $registro['registrados'], 'com certificado enviado: '.$registro['comCertificado'], 'border-t-slate-300'],
        ] as $indice => [$rotulo, $valor, $detalhe, $borda])
          <div wire:key="resumo-{{ $indice }}" class="min-w-0 rounded-lg border border-t-4 border-slate-200 {{ $borda }} bg-white px-3.5 py-3 shadow-[var(--shadow-cartao)] sm:px-4 sm:py-3.5">
            <p class="text-xs font-semibold text-slate-600">{{ $rotulo }}</p>
            <p class="mt-0.5 text-[1.75rem] leading-tight font-extrabold text-slate-900 tabular-nums sm:text-[2rem]">{{ $valor }}</p>
            <p class="mt-1 text-[0.6875rem] leading-snug text-slate-600 sm:text-xs">{{ $detalhe }}</p>
          </div>
        @endforeach
      </section>

      <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
        {{-- Situação: rosca + legenda em HTML com os números (a cor não é a única pista). --}}
        <section class="{{ $cartao }}" aria-labelledby="titulo-status">
          <h2 id="titulo-status" class="text-[0.9375rem] font-extrabold text-slate-900">Situação dos projetos</h2>
          <p class="mt-0.5 text-xs text-slate-600">{{ $escopo }}</p>
          <div wire:key="grafico-status-{{ md5(json_encode($graficos['status'])) }}" x-data="grafico(@js($graficos['status']))" class="mt-3">
            <div wire:ignore class="relative mx-auto h-[12rem] max-w-[12rem]">
              <canvas x-ref="tela" role="img" aria-label="Situação dos projetos. {{ $resumo($numeros['status']) }}"></canvas>
            </div>
          </div>
          <ul class="mt-4 grid grid-cols-1 gap-x-6 gap-y-2 text-[0.8125rem] min-[24rem]:grid-cols-2">
            @foreach ($numeros['status'] as $linha)
              <li wire:key="legenda-status-{{ $linha['chave'] }}" class="flex min-w-0 items-center gap-2">
                <span aria-hidden="true" class="size-3 shrink-0 rounded-sm {{ $amostra[$corStatus[$linha['chave']]] }}"></span>
                <span class="truncate text-slate-700">{{ $linha['rotulo'] }}</span>
                <span class="ml-auto font-bold text-slate-900 tabular-nums">{{ $linha['total'] }}</span>
              </li>
            @endforeach
          </ul>
        </section>

        <section class="{{ $cartao }}" aria-labelledby="titulo-areas">
          <h2 id="titulo-areas" class="text-[0.9375rem] font-extrabold text-slate-900">Projetos por área solicitante</h2>
          <p class="mt-0.5 text-xs text-slate-600">Curso ou setor que pediu o projeto</p>
          <div wire:key="grafico-areas-{{ md5(json_encode($graficos['areas'])) }}" x-data="grafico(@js($graficos['areas']))" class="mt-3">
            <div wire:ignore class="relative h-[17rem]">
              <canvas x-ref="tela" role="img" aria-label="Projetos por área solicitante. {{ $resumo($numeros['areas']) }}"></canvas>
            </div>
          </div>
        </section>

        {{-- Caminho do registro: barras em HTML, uma por fase; a última (registrado) em verde. No celular o
             nome da fase fica em cima da barra. --}}
        <section class="{{ $cartao }}" aria-labelledby="titulo-registro">
          <h2 id="titulo-registro" class="text-[0.9375rem] font-extrabold text-slate-900">Caminho do registro no INPI</h2>
          <p class="mt-0.5 text-xs text-slate-600">Projetos concluídos em cada fase</p>
          <ol class="mt-4 flex flex-col gap-3 sm:gap-2.5">
            @foreach ($registro['fases'] as $fase)
              @php $final = $loop->last; @endphp
              <li wire:key="fase-{{ $fase['chave'] }}" class="grid grid-cols-[1fr_auto] items-center gap-x-3 gap-y-1 text-[0.8125rem] sm:grid-cols-[11rem_1fr_2rem]">
                <span class="min-w-0 text-slate-700">{{ $fase['rotulo'] }}</span>
                <span aria-hidden="true" class="col-span-2 row-start-2 h-5 overflow-hidden rounded bg-slate-100 sm:col-span-1 sm:col-start-2 sm:row-start-1">
                  <span class="block h-full rounded {{ $final ? 'bg-emerald-600' : 'bg-primary' }} {{ $fase['total'] > 0 ? 'min-w-1' : '' }}" style="width: {{ round($fase['total'] * 100 / $maiorFase, 1) }}%"></span>
                </span>
                <span class="text-right font-bold text-slate-900 tabular-nums sm:col-start-3">{{ $fase['total'] }}</span>
              </li>
            @endforeach
          </ol>
          <p class="mt-4 text-xs text-slate-600"><span class="tabular-nums">{{ $registro['aguardando'] }}</span> aguardando · <span class="tabular-nums">{{ $registro['registrados'] }}</span> {{ $registro['registrados'] === 1 ? 'registrado' : 'registrados' }}</p>
        </section>

        <section class="{{ $cartao }}" aria-labelledby="titulo-semestres">
          <h2 id="titulo-semestres" class="text-[0.9375rem] font-extrabold text-slate-900">Projetos por semestre</h2>
          <p class="mt-0.5 text-xs text-slate-600">Total e concluídos{{ $semestreFiltrado ? ', em todos os semestres' : '' }}</p>
          <div wire:key="grafico-semestres-{{ md5(json_encode($graficos['semestres'])) }}" x-data="grafico(@js($graficos['semestres']))" class="mt-3">
            <div wire:ignore class="relative h-[16rem]">
              <canvas x-ref="tela" role="img" aria-label="Projetos por semestre. {{ collect($numeros['porSemestre'])->map(fn ($linha) => "{$linha['semestre']}: {$linha['total']} projetos, {$linha['concluidos']} concluídos")->implode('; ') }}"></canvas>
            </div>
          </div>
        </section>

        <section class="{{ $cartao }}" aria-labelledby="titulo-finalidades">
          <h2 id="titulo-finalidades" class="text-[0.9375rem] font-extrabold text-slate-900">Finalidade</h2>
          <p class="mt-0.5 text-xs text-slate-600">Para que o projeto foi feito</p>
          <div wire:key="grafico-finalidades-{{ md5(json_encode($graficos['finalidades'])) }}" x-data="grafico(@js($graficos['finalidades']))" class="mt-3">
            <div wire:ignore class="relative h-[16rem]">
              <canvas x-ref="tela" role="img" aria-label="Finalidade. {{ $resumo($numeros['finalidades']) }}"></canvas>
            </div>
          </div>
        </section>

        <section class="{{ $cartao }}" aria-labelledby="titulo-taxa">
          <h2 id="titulo-taxa" class="text-[0.9375rem] font-extrabold text-slate-900">Taxa de conclusão por semestre</h2>
          <p class="mt-0.5 text-xs text-slate-600">Concluídos ÷ projetos do semestre{{ $semestreFiltrado ? ', em todos os semestres' : '' }}</p>
          @if ($numeros['taxaConclusao'] === [])
            <p class="mt-3 grid h-[16rem] place-items-center rounded-md bg-slate-50 px-4 text-center text-[0.8125rem] text-slate-600">Nenhum semestre encerrado com projetos ainda.</p>
          @else
            <div wire:key="grafico-taxa-{{ md5(json_encode($graficos['taxa'])) }}" x-data="grafico(@js($graficos['taxa']))" class="mt-3">
              <div wire:ignore class="relative h-[16rem]">
                <canvas x-ref="tela" role="img" aria-label="Taxa de conclusão por semestre. {{ $resumo($numeros['taxaConclusao'], 'semestre', 'percentual', '%') }}"></canvas>
              </div>
            </div>
          @endif
          @if ($numeros['semestreForaDaTaxa'])
            <p id="nota-taxa" class="mt-3 text-xs text-slate-600">O semestre {{ $numeros['semestreForaDaTaxa'] }} (vigente) fica de fora até terminar.</p>
          @endif
        </section>
      </div>
    @endif
  </main>
  </div>
</div>
