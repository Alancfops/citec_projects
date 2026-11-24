{{-- Placeholder do rascunho: o frontend-dev troca por cartões e gráficos (prévia em .superpowers/brainstorm). --}}
<main class="p-4">
  <h1>Painel de dados</h1>
  <select wire:model.live="semestre" aria-label="Semestre">
    <option value="">Todos os semestres</option>
    @foreach ($semestres as $opcao)
      <option value="{{ $opcao['id'] }}">{{ $opcao['semestre'] }}{{ $opcao['vigente'] ? ' (vigente)' : '' }}</option>
    @endforeach
  </select>
  <pre>{{ json_encode($numeros, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
</main>
