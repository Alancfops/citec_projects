{{-- Pílula da situação de publicação ou de registro (aba Publicações). Três grupos de cor, sempre com o
     rótulo escrito (a cor nunca é a única pista): publicado/registrado em verde com ✓; problema (recusado,
     incompatível, suspenso, abandonado) em laranja com "!"; o resto (não, não publicável, doado, aguardando
     teste, solicitado, não registrável) neutro. Em branco vira um traço.
     Recebe: $valor (chave ou null), $rotulo (texto ou null). --}}
@php
  $grupo = match ($valor) {
      'sim', 'registrado' => 'publicado',
      'recusado', 'incompativel', 'suspenso', 'abandonado' => 'problema',
      default => 'neutro',
  };
  $cores = [
      'publicado' => \App\Support\Cores::STATUS['concluido'],
      'problema' => \App\Support\Cores::STATUS['nao_finalizado'],
      'neutro' => \App\Support\Cores::STATUS['nao_iniciado'],
  ][$grupo];
@endphp
@if ($valor === null || $rotulo === null)
  <span class="text-sm text-slate-500"><span aria-hidden="true">—</span><span class="sr-only">Em branco</span></span>
@else
  <span data-grupo="{{ $grupo }}" class="inline-flex max-w-full items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-semibold {{ $cores }}">
    @if ($grupo === 'publicado')
      <svg aria-hidden="true" class="size-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m3.5 8.5 3 3 6-7"/></svg>
    @elseif ($grupo === 'problema')
      <svg aria-hidden="true" class="size-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M8 3.5v5.5"/><circle cx="8" cy="12.25" r=".6" fill="currentColor"/></svg>
    @endif
    <span>{{ $rotulo }}</span>
  </span>
@endif
