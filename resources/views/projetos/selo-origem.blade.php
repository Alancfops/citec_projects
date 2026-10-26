{{-- Projeto que veio de outro semestre (transferência). --}}
@if ($projeto->quadro_origem_id)
  <span class="inline-flex shrink-0 items-center gap-1 rounded border border-accent-200 bg-accent-50 px-1.5 text-[0.6875rem] font-semibold whitespace-nowrap text-accent-800">
    <svg aria-hidden="true" class="size-3" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 8h11m0 0-4-4m4 4-4 4"/></svg>
    Transferido de {{ $projeto->quadroOrigem?->semestre }}
  </span>
@endif
