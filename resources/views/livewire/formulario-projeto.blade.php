{{-- Janela larga como a do detalhe, com os campos num cartão branco em duas colunas (uma no celular),
     para caber sem rolar: primeiro o que aparece no cartão do quadro (nome, professor, curso, devs,
     etapa), depois os detalhes; a observação ocupa a linha toda. --}}
<form wire:submit="salvar" class="flex flex-col gap-4"
      x-data x-on:formulario-com-erro.window="$nextTick(() => $el.querySelector('[aria-invalid=true]')?.focus())">
  <div class="grid gap-x-5 gap-y-3.5 rounded-lg border border-slate-200 bg-white p-5 sm:grid-cols-2">
    <div class="contents">
      @foreach ([
        'nome' => ['Nome do projeto*', null],
        'professor_cliente' => ['Professor / Cliente', null],
        'curso_setor_solicitante' => ['Curso / Setor', null],
        'devs_texto' => ['Dev(s)', 'Separe os nomes por vírgula'],
      ] as $campo => [$rotulo, $dica])
        @include('projetos.campo-texto', ['campo' => $campo, 'rotulo' => $rotulo, 'dica' => $dica, 'valor' => $this->{$campo}])
      @endforeach

      @unless ($projeto)
        <div class="space-y-1.5">
          <label for="etapa" class="rotulo-campo">Etapa</label>
          <div class="relative">
            <select id="etapa" wire:model="etapa" aria-describedby="etapa_ajuda" class="campo cursor-pointer appearance-none pr-9">
              @foreach ([...\App\Models\Etapa::ROTULOS_NOME, 'concluido' => 'Concluídos'] as $chave => $rotulo)
                <option value="{{ $chave }}" @selected($etapa === $chave)>{{ $rotulo }}</option>
              @endforeach
            </select>
            <img src="{{ asset('icones/seta-baixo.svg') }}" alt="" width="14" height="14" class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2">
          </div>
          <p id="etapa_ajuda" class="text-xs text-slate-500">As etapas anteriores entram como concluídas.</p>
        </div>
      @endunless
    </div>

    <div class="contents">
      @include('projetos.campo-texto', ['campo' => 'aluno_solicitante', 'rotulo' => 'Aluno solicitante', 'dica' => null, 'valor' => $aluno_solicitante])

      {{-- O campo "Qual finalidade?" aparece por CSS (:has) quando "Outro" está marcado — funciona antes
           do JS carregar e ao reabrir o formulário com erro. O Alpine só leva o foco até ele: com a lista
           fechada, setas e letras trocam a opção a cada tecla, e aí não puxamos o foco (quem só passou
           por "Outro" seria tirado da lista). O campo é o próximo no Tab. --}}
      @php $erroFinalidade = $errors->first('finalidade'); @endphp
      <div class="group/finalidade flex flex-col gap-4"
           x-data="{ porTeclado: false }">
        <div class="space-y-1.5">
          <label for="finalidade" class="rotulo-campo {{ $erroFinalidade ? 'text-red-600' : '' }}">Finalidade</label>
          <div class="relative">
            <select id="finalidade" wire:model="finalidade"
                    x-on:keydown="porTeclado = /^(Arrow|Page|Home$|End$|\S$)/.test($event.key)"
                    x-on:change="if ($event.target.value === 'outro' && ! porTeclado) $nextTick(() => $refs.outro.focus()); porTeclado = false"
                    @if ($erroFinalidade) aria-invalid="true" aria-describedby="finalidade_ajuda" @endif
                    class="campo cursor-pointer appearance-none pr-9 {{ $erroFinalidade ? 'campo-com-erro' : '' }}">
              <option value="" @selected(blank($finalidade))>Não informada</option>
              @foreach (\App\Models\Projeto::ROTULOS_FINALIDADE as $chave => $rotulo)
                <option value="{{ $chave }}" @selected($finalidade === $chave)>{{ $rotulo }}</option>
              @endforeach
            </select>
            <img src="{{ asset('icones/seta-baixo.svg') }}" alt="" width="14" height="14" class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2">
          </div>
          @if ($erroFinalidade)
            <p id="finalidade_ajuda" class="text-xs font-medium text-red-600">{{ $erroFinalidade }}</p>
          @endif
        </div>

        <div id="finalidade_outro_campo" class="hidden group-has-[option[value=outro]:checked]/finalidade:block">
          @include('projetos.campo-texto', ['campo' => 'finalidade_outro', 'rotulo' => 'Qual finalidade?*', 'dica' => null,
            'valor' => $finalidade_outro, 'atributos' => 'x-ref=outro'])
        </div>
      </div>

      @include('projetos.campo-texto', ['campo' => 'orientador', 'rotulo' => 'Orientador', 'dica' => null, 'valor' => $orientador])

      @php $erroObservacao = $errors->first('observacao'); @endphp
      <div class="space-y-1.5 sm:col-span-2">
        <label for="observacao" class="rotulo-campo {{ $erroObservacao ? 'text-red-600' : '' }}">Observação</label>
        <textarea id="observacao" wire:model="observacao" rows="2" maxlength="{{ \App\Models\Projeto::MAXIMO_OBSERVACAO }}"
                  placeholder="Recados, combinados com o cliente, pendências…"
                  @if ($erroObservacao) aria-invalid="true" @endif aria-describedby="observacao_ajuda"
                  class="campo resize-y {{ $erroObservacao ? 'campo-com-erro' : '' }}">{{ $observacao }}</textarea>
        <p id="observacao_ajuda" class="text-xs {{ $erroObservacao ? 'font-medium text-red-600' : 'text-slate-500' }}">{{ $erroObservacao ?: 'Opcional. Qualquer pessoa do setor pode deixar uma observação.' }}</p>
      </div>
    </div>
  </div>

  <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
    @if ($projeto)
      <button type="button" class="botao-secundario cursor-pointer" wire:click="$parent.abrir({{ $projeto->id }})">Cancelar</button>
    @else
      <button type="button" class="botao-secundario cursor-pointer" wire:click="$parent.fecharPainel()">Cancelar</button>
    @endif
    <button type="submit" class="botao-acao cursor-pointer py-2.5 sm:px-8">
      @unless ($projeto)
        <svg aria-hidden="true" class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
      @endunless
      {{ $projeto ? 'Salvar alterações' : 'Criar projeto' }}
    </button>
  </div>
</form>
