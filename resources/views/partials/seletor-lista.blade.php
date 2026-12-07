{{-- Caixa de seleção no estilo das etapas (no lugar do <select> nativo, cuja lista aberta não aceita
     estilo): botão com a opção atual e uma lista com ✓ na escolhida. Teclado: Enter/Espaço ou seta abre,
     setas andam, Esc fecha e volta ao botão.
     Parâmetros: $id, $rotulo (nome acessível), $opcoes [valor => texto], $atual (valor ou ''),
     $acao (fn ($valor) => expressão do wire:click), $classe (aparência do botão); opcionais:
     $vazio (texto sem escolha), $paraCima, $erro, $descricao (id do texto de ajuda),
     $aoEscolher (JS rodado no clique da opção, com `valor` = a opção escolhida),
     $confirmar ([valor => ['titulo', 'mensagem', 'botao']]: a opção passa pela janela de confirmação),
     $vazioEscolhido (true quando a opção '' é uma escolha de verdade, ex. "Todos os semestres": não fica apagada). --}}
@php
  $atual = (string) ($atual ?? '');
  $texto = $opcoes[$atual] ?? ($vazio ?? '');
@endphp
<div class="relative" x-data="{ aberto: false }"
     x-on:click.outside="aberto = false" x-on:keydown.escape.stop="if (aberto) { aberto = false; $refs.botao.focus() }">
  <button type="button" id="{{ $id }}" x-ref="botao"
          aria-haspopup="listbox" aria-controls="{{ $id }}-opcoes" aria-expanded="false" x-bind:aria-expanded="aberto"
          aria-label="{{ $rotulo }}: {{ $texto }}"
          @if ($erro ?? false) aria-invalid="true" @endif @if ($descricao ?? null) aria-describedby="{{ $descricao }}" @endif
          x-on:click="aberto = ! aberto; if (aberto) $nextTick(() => ($refs.opcoes.querySelector('[aria-selected=true]') ?? $refs.opcoes.firstElementChild).focus())"
          x-on:keydown.arrow-down.prevent="aberto = true; $nextTick(() => ($refs.opcoes.querySelector('[aria-selected=true]') ?? $refs.opcoes.firstElementChild).focus())"
          class="flex w-full cursor-pointer items-center gap-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $classe }}">
    <span class="min-w-0 flex-1 truncate {{ $atual === '' && ! ($vazioEscolhido ?? false) ? 'text-slate-500' : '' }}">{{ $texto }}</span>
    <svg aria-hidden="true" class="size-3.5 shrink-0 transition-transform" x-bind:class="aberto && 'rotate-180'" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m4 6 4 4 4-4"/></svg>
  </button>

  <div id="{{ $id }}-opcoes" x-ref="opcoes" role="listbox" aria-label="{{ $rotulo }}"
       x-show="aberto" x-cloak x-transition.opacity.duration.100ms
       x-on:keydown.arrow-down.prevent="($event.target.nextElementSibling ?? $el.firstElementChild).focus()"
       x-on:keydown.arrow-up.prevent="($event.target.previousElementSibling ?? $el.lastElementChild).focus()"
       class="absolute right-0 z-20 max-h-64 min-w-full overflow-y-auto rounded-lg border border-slate-200 bg-white p-1 shadow-[0_8px_24px_rgba(17,32,65,0.16)] {{ ($paraCima ?? false) ? 'bottom-full mb-1' : 'top-full mt-1' }}">
    @foreach ($opcoes as $valor => $nome)
      @php
        $marcada = $atual === (string) $valor;
        $pergunta = $marcada ? null : ($confirmar[$valor] ?? null);
      @endphp
      <button type="button" role="option" aria-selected="{{ $marcada ? 'true' : 'false' }}" data-valor="{{ $valor }}"
              @if ($pergunta) data-confirmar="{{ $pergunta['mensagem'] }}" data-confirmar-titulo="{{ $pergunta['titulo'] }}" data-confirmar-botao="{{ $pergunta['botao'] }}" @endif
              wire:click="{{ $acao($valor) }}" x-on:click="const valor = $el.dataset.valor; aberto = false; $refs.botao.focus(); {{ $aoEscolher ?? '' }}"
              class="flex w-full cursor-pointer items-center gap-2.5 rounded-md px-2.5 py-2 text-left text-sm whitespace-nowrap text-slate-800 hover:bg-slate-50 focus:bg-primary-50 focus:outline-none {{ $marcada ? 'font-semibold' : '' }}">
        <span class="flex-1">{{ $nome }}</span>
        @if ($marcada)
          <svg aria-hidden="true" class="size-4 shrink-0 text-primary" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m3.5 8.5 3 3 6-7"/></svg>
        @endif
      </button>
    @endforeach
  </div>
</div>
