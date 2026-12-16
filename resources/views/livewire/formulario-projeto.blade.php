{{-- Janela larga como a do detalhe, com os campos num cartão branco em duas colunas (uma no celular),
     para caber sem rolar: primeiro o que aparece no cartão do quadro (nome, professor, curso, devs,
     etapa), depois os detalhes; a observação ocupa a linha toda. Etapa e Finalidade usam a caixa de
     seleção do sistema (partials/seletor-lista), que grava a escolha na hora. --}}
<form wire:submit="salvar" class="flex flex-col gap-4"
      x-data x-on:formulario-com-erro.window="$nextTick(() => $el.querySelector('[aria-invalid=true]')?.focus())">
  <div class="grid gap-x-5 gap-y-3 rounded-lg border border-slate-200 bg-white p-5 sm:grid-cols-2">
    <div class="contents">
      {{-- Nome na linha toda (títulos acadêmicos são longos), com o nome do app logo abaixo. --}}
      <div class="sm:col-span-2">
        @include('projetos.campo-texto', ['campo' => 'nome', 'rotulo' => 'Nome do projeto*', 'dica' => null, 'valor' => $nome])
      </div>
      @include('projetos.campo-texto', ['campo' => 'nome_app', 'rotulo' => 'Nome do app', 'valor' => $nome_app,
        'dica' => 'Nome curto do app. Serve para juntar o projeto com outras planilhas.',
        'atributos' => 'maxlength="'.\App\Models\Projeto::MAXIMO_NOME_APP.'"'])

      @foreach ([
        'professores_texto' => ['Professor / Cliente', 'Separe os nomes por vírgula'],
        'curso_setor_solicitante' => ['Curso / Setor', null],
        'devs_texto' => ['Dev(s)', 'Separe os nomes por vírgula'],
      ] as $campo => [$rotulo, $dica])
        @include('projetos.campo-texto', ['campo' => $campo, 'rotulo' => $rotulo, 'dica' => $dica, 'valor' => $this->{$campo}])
      @endforeach

      @unless ($projeto)
        {{-- Erro de etapa vem do servidor (etapa sem permissão para criar nela). --}}
        @php $erroEtapa = $errors->first('etapa'); @endphp
        <div class="space-y-1.5">
          <label for="etapa" class="rotulo-campo {{ $erroEtapa ? 'text-red-600' : '' }}">Etapa</label>
          @include('partials.seletor-lista', [
            'id' => 'etapa', 'rotulo' => 'Etapa', 'descricao' => $erroEtapa ? 'etapa_erro etapa_ajuda' : 'etapa_ajuda',
            'opcoes' => [...\App\Models\Etapa::ROTULOS_NOME, 'concluido' => 'Concluídos'],
            'atual' => $etapa,
            'acao' => fn ($valor) => "\$set('etapa', '{$valor}')",
            'erro' => (bool) $erroEtapa,
            'classe' => 'campo '.($erroEtapa ? 'campo-com-erro' : ''),
          ])
          @if ($erroEtapa)
            <p id="etapa_erro" class="text-xs font-medium text-red-600">{{ $erroEtapa }}</p>
          @endif
          <p id="etapa_ajuda" class="text-xs text-slate-500">As etapas anteriores entram como concluídas.</p>
        </div>
      @endunless
    </div>

    <div class="contents">
      @include('projetos.campo-texto', ['campo' => 'aluno_solicitante', 'rotulo' => 'Aluno solicitante', 'dica' => null, 'valor' => $aluno_solicitante])

      {{-- "Qual finalidade?" só aparece com "Outro" escolhido, ao lado da lista (a janela não cresce).
           Escolher "Outro" leva o foco até ele (o campo nasce na volta do servidor e se foca se a escolha
           acabou de acontecer); abrir o formulário de um projeto que já tem "Outro" não puxa o foco. A
           lista abre para cima: embaixo dela não há espaço na janela. --}}
      @php $erroFinalidade = $errors->first('finalidade'); @endphp
      <div class="grid gap-3 {{ $finalidade === 'outro' ? 'grid-cols-2' : '' }}" x-data="{ escolheuOutro: false }">
        <div class="min-w-0 space-y-1.5">
          <label for="finalidade" class="rotulo-campo {{ $erroFinalidade ? 'text-red-600' : '' }}">Finalidade</label>
          @include('partials.seletor-lista', [
            'id' => 'finalidade', 'rotulo' => 'Finalidade',
            'opcoes' => ['' => 'Não informada', ...\App\Models\Projeto::ROTULOS_FINALIDADE],
            'atual' => in_array($finalidade, \App\Models\Projeto::FINALIDADES, true) ? $finalidade : '',
            'acao' => fn ($valor) => "\$set('finalidade', '{$valor}')",
            'aoEscolher' => "escolheuOutro = valor === 'outro'",
            'paraCima' => true,
            'erro' => (bool) $erroFinalidade, 'descricao' => $erroFinalidade ? 'finalidade_ajuda' : null,
            'classe' => 'campo '.($erroFinalidade ? 'campo-com-erro' : ''),
          ])
          @if ($erroFinalidade)
            <p id="finalidade_ajuda" class="text-xs font-medium text-red-600">{{ $erroFinalidade }}</p>
          @endif
        </div>

        @if ($finalidade === 'outro')
          <div id="finalidade_outro_campo" class="min-w-0">
            @include('projetos.campo-texto', ['campo' => 'finalidade_outro', 'rotulo' => 'Qual finalidade?*', 'dica' => null,
              'valor' => $finalidade_outro, 'atributos' => 'x-init="if (escolheuOutro) { escolheuOutro = false; $nextTick(() => $el.focus()) }"'])
          </div>
        @endif
      </div>

      @include('projetos.campo-texto', ['campo' => 'orientador', 'rotulo' => 'Orientador', 'dica' => null, 'valor' => $orientador])

      {{-- Quem entra pelo login acadêmico com o perfil Desenvolvedor ou Cliente vê só os projetos com o login dele. --}}
      @can('matriculas')
      <div class="sm:col-span-2">
        @include('projetos.campo-texto', ['campo' => 'logins_texto', 'rotulo' => 'Acesso CESMAC',
          'dica' => 'Matrícula, usuário ou e-mail @cesmac.edu.br dos devs e do cliente, separados por vírgula. Com o perfil Desenvolvedor ou Cliente, eles veem só este projeto.',
          'valor' => $logins_texto])
      </div>
      @endcan

      @unless ($projeto)
      {{-- Só no projeto novo: vira o primeiro recado das observações. --}}
      @php $erroObservacao = $errors->first('observacao'); @endphp
      <div class="space-y-1.5 sm:col-span-2">
        <label for="observacao" class="rotulo-campo {{ $erroObservacao ? 'text-red-600' : '' }}">Observação</label>
        <textarea id="observacao" wire:model="observacao" rows="2" maxlength="{{ \App\Models\Recado::MAXIMO }}"
                  placeholder="Recados, combinados com o cliente, pendências…"
                  @if ($erroObservacao) aria-invalid="true" @endif aria-describedby="observacao_ajuda"
                  class="campo resize-y {{ $erroObservacao ? 'campo-com-erro' : '' }}">{{ $observacao }}</textarea>
        <p id="observacao_ajuda" class="text-xs {{ $erroObservacao ? 'font-medium text-red-600' : 'text-slate-500' }}">{{ $erroObservacao ?: 'Opcional. Vira o primeiro recado das observações do projeto.' }}</p>
      </div>
      @endunless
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
