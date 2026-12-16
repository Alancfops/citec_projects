{{-- Selos ao lado do semestre no topo da janela do projeto (quadro e Publicações): finalidade e transferência. --}}
@if ($projeto->rotuloFinalidade())
  <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[0.6875rem] font-bold text-slate-600">{{ $projeto->rotuloFinalidade() }}</span>
@endif
@if ($projeto->quadroOrigem)
  <span class="rounded bg-accent-50 px-1.5 py-0.5 text-[0.6875rem] font-bold text-accent-800">Transferido de {{ $projeto->quadroOrigem->semestre }}</span>
@endif
