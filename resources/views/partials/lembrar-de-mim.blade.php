{{-- "Lembrar de mim" das telas de acesso (App\Livewire\Entrar::$lembrar). A label inteira é clicável e tem
     altura de toque; a explicação fica ligada à caixa por aria-describedby. Recebe $explica. --}}
<div class="mt-5 border-t border-slate-200 pt-4">
  <label for="lembrar" class="flex min-h-11 cursor-pointer items-start gap-3 rounded-lg py-1">
    <input type="checkbox" id="lembrar" wire:model="lembrar" aria-describedby="lembrar-explica"
           class="mt-0.5 size-5 shrink-0 cursor-pointer rounded accent-[var(--color-primary)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
    <span class="min-w-0">
      <span class="block text-sm font-bold text-slate-900">Lembrar de mim neste aparelho</span>
      <span id="lembrar-explica" class="mt-0.5 block text-xs text-slate-600">{{ $explica }}</span>
    </span>
  </label>
</div>
