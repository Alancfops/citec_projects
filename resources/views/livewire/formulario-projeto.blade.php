{{-- Duas colunas no computador, cada uma num cartão branco como no detalhe do projeto: quem é o
     projeto à esquerda, finalidade/orientação/observação à direita. No celular, uma coluna só. --}}
<form wire:submit="salvar" class="flex flex-col gap-5"
      x-data x-on:formulario-com-erro.window="$nextTick(() => $el.querySelector('[aria-invalid=true]')?.focus())">
  <div class="grid gap-5 lg:grid-cols-2">
    <div class="flex min-w-0 flex-col gap-4 rounded-lg border border-zinc-200 bg-white p-4">
      @foreach ([
        'nome' => ['Nome do projeto*', null],
        'professor_cliente' => ['Professor / Cliente', null],
        'aluno_solicitante' => ['Aluno solicitante', null],
        'devs_texto' => ['Dev(s)', 'Separe os nomes por vírgula'],
        'curso_setor_solicitante' => ['Curso / Setor', null],
      ] as $campo => [$rotulo, $dica])
        @include('projetos.campo-texto', ['campo' => $campo, 'rotulo' => $rotulo, 'dica' => $dica, 'valor' => $this->{$campo}])
      @endforeach
    </div>

    <div class="flex min-w-0 flex-col gap-4 rounded-lg border border-zinc-200 bg-white p-4">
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
      <div class="space-y-1.5">
        <label for="observacao" class="rotulo-campo {{ $erroObservacao ? 'text-red-600' : '' }}">Observação</label>
        <textarea id="observacao" wire:model="observacao" rows="3" maxlength="{{ \App\Models\Projeto::MAXIMO_OBSERVACAO }}"
                  placeholder="Recados, combinados com o cliente, pendências…"
                  @if ($erroObservacao) aria-invalid="true" @endif aria-describedby="observacao_ajuda"
                  class="campo resize-y {{ $erroObservacao ? 'campo-com-erro' : '' }}">{{ $observacao }}</textarea>
        <p id="observacao_ajuda" class="text-xs {{ $erroObservacao ? 'font-medium text-red-600' : 'text-zinc-500' }}">{{ $erroObservacao ?: 'Opcional. Qualquer pessoa do setor pode deixar uma observação.' }}</p>
      </div>
    </div>
  </div>

  <div class="flex gap-3">
    <button type="submit" class="botao-primario flex-1 cursor-pointer py-2.5 sm:flex-none sm:px-10">Salvar</button>
    @if ($projeto)
      <button type="button" class="botao-texto cursor-pointer" wire:click="$parent.abrir({{ $projeto->id }})">Cancelar</button>
    @else
      <button type="button" class="botao-texto cursor-pointer" wire:click="$parent.fecharPainel()">Cancelar</button>
    @endif
  </div>
</form>
