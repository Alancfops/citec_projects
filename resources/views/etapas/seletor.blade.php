{{-- Seletor de estado de uma etapa: pílula com a cor do estado; o menu traz as 4 opções com o ponto de
     cor e ✓ na atual. Teclado: Enter/Espaço abre, setas andam, Esc fecha e volta ao botão. Abre para
     cima nas últimas etapas, para não passar da borda da janela. Com $confirmarConclusao (a mensagem), a opção
     "Concluída" passa pela janela de confirmação: é a última etapa que falta e concluiria o projeto. $opcoes
     (opcional): só esses estados no menu (ex.: quem só pode iniciar a etapa vê Pendente e Em andamento). --}}
@php $rotulo = \App\Models\Etapa::ROTULOS_ESTADO[$etapa->estado] ?? $etapa->estado; @endphp
<div class="relative shrink-0 {{ $largura }}" x-data="{ aberto: false }"
     x-on:click.outside="aberto = false" x-on:keydown.escape.stop="if (aberto) { aberto = false; $refs.botao.focus() }">
  <button type="button" id="etapa-{{ $etapa->id }}-estado" x-ref="botao"
          aria-haspopup="listbox" aria-controls="etapa-{{ $etapa->id }}-opcoes" aria-expanded="false" x-bind:aria-expanded="aberto"
          aria-label="Estado de {{ $etapa->rotuloNome() }}: {{ $rotulo }}"
          x-on:click="aberto = ! aberto; if (aberto) $nextTick(() => $refs.opcoes.querySelector('[aria-selected=true]').focus())"
          x-on:keydown.arrow-down.prevent="aberto = true; $nextTick(() => $refs.opcoes.querySelector('[aria-selected=true]').focus())"
          class="flex w-full cursor-pointer items-center gap-2 rounded-full border py-1 pr-2 pl-2.5 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $erro ? 'border-red-600 bg-red-50 text-slate-900' : \App\Support\Cores::estado($etapa->estado) }}"
          @if ($erro) aria-invalid="true" @endif>
    <span class="size-2 shrink-0 rounded-full {{ \App\Support\Cores::ponto($etapa->estado) }}" aria-hidden="true"></span>
    <span class="flex-1 text-left whitespace-nowrap">{{ $rotulo }}</span>
    <svg aria-hidden="true" class="size-3.5 shrink-0 transition-transform" x-bind:class="aberto && 'rotate-180'" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m4 6 4 4 4-4"/></svg>
  </button>

  <div id="etapa-{{ $etapa->id }}-opcoes" x-ref="opcoes" role="listbox" aria-label="Estado de {{ $etapa->rotuloNome() }}"
       x-show="aberto" x-cloak x-transition.opacity.duration.100ms
       x-on:keydown.arrow-down.prevent="($event.target.nextElementSibling ?? $el.firstElementChild).focus()"
       x-on:keydown.arrow-up.prevent="($event.target.previousElementSibling ?? $el.lastElementChild).focus()"
       class="absolute right-0 z-20 w-48 rounded-lg border border-slate-200 bg-white p-1 shadow-[0_8px_24px_rgba(17,32,65,0.16)] {{ ($paraCima ?? false) ? 'bottom-full mb-1' : 'top-full mt-1' }}">
    @foreach (array_intersect_key(\App\Models\Etapa::ROTULOS_ESTADO, array_flip($opcoes ?? \App\Models\Etapa::ESTADOS)) as $chave => $nome)
      @php $marcada = $etapa->estado === $chave; @endphp
      <button type="button" role="option" aria-selected="{{ $marcada ? 'true' : 'false' }}"
              @if ($chave === 'concluida' && filled($confirmarConclusao ?? null))
                data-confirmar="{{ $confirmarConclusao }}" data-confirmar-titulo="Concluir projeto?" data-confirmar-botao="Concluir projeto"
              @endif
              wire:click="mudarEstado({{ $etapa->id }}, '{{ $chave }}')" x-on:click="aberto = false"
              class="flex w-full cursor-pointer items-center gap-2.5 rounded-md px-2.5 py-2 text-left text-sm text-slate-800 hover:bg-slate-50 focus:bg-primary-50 focus:outline-none {{ $marcada ? 'font-semibold' : '' }}">
        <span class="size-2.5 shrink-0 rounded-full {{ \App\Support\Cores::ponto($chave) }}" aria-hidden="true"></span>
        <span class="flex-1">{{ $nome }}</span>
        @if ($marcada)
          <svg aria-hidden="true" class="size-4 shrink-0 text-primary" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m3.5 8.5 3 3 6-7"/></svg>
        @endif
      </button>
    @endforeach
  </div>
</div>
