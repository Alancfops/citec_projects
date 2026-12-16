{{-- "Lembre de mim" das telas de acesso (App\Livewire\Entrar::$lembrar). A label inteira é clicável e tem
     altura de toque. Quem inclui decide a posição (na tela de entrar, na linha do "Esqueceu a senha?"). --}}
<label for="lembrar" class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg py-1">
  <input type="checkbox" id="lembrar" wire:model="lembrar"
         class="size-5 shrink-0 cursor-pointer rounded accent-[var(--color-primary)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
  <span class="text-sm font-bold whitespace-nowrap text-slate-900">Lembre de mim</span>
</label>
