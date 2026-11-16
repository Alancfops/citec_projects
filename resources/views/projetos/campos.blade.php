{{-- Dados do projeto em grade (janela do projeto) ou em lista (coluna estreita da página do projeto). --}}
<dl class="grid grid-cols-1 gap-px overflow-hidden rounded-lg border border-slate-200 bg-slate-200 {{ ($lista ?? false) ? '' : 'sm:grid-cols-2' }}">
  @foreach ([
    'Professor/Cliente' => $projeto->professor_cliente,
    'Aluno solicitante' => $projeto->aluno_solicitante,
    'Dev(s)' => $projeto->devs_texto,
    'Curso/setor' => $projeto->curso_setor_solicitante,
    'Finalidade' => $projeto->rotuloFinalidade(),
    'Orientador' => $projeto->orientador,
  ] as $rotulo => $valor)
    <div class="flex flex-col gap-1 bg-white p-3">
      <dt class="text-xs font-medium text-slate-500">{{ $rotulo }}</dt>
      <dd class="text-sm font-semibold text-slate-900">@include('partials.valor', ['valor' => $valor])</dd>
    </div>
  @endforeach
  {{-- Matrícula é dado pessoal: só quem cadastra o projeto vê a lista. --}}
  @if ($projeto->logins_cesmac !== [] && Gate::allows('editar_projetos'))
    <div id="acesso-cesmac" class="flex flex-col gap-1 bg-white p-3 sm:col-span-2">
      <dt class="text-xs font-medium text-slate-500">Acesso CESMAC</dt>
      <dd class="text-sm font-semibold text-slate-900">{{ $projeto->logins_texto }}</dd>
    </div>
  @endif
</dl>
