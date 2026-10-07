{{-- Marca na faixa azul: a logo da CESMAC/CITEC num selo branco (ela é escura e some no azul). O selo
     é branco fixo (bg-[#fff]) para continuar branco também no modo escuro. --}}
<a href="{{ route('raiz') }}" class="flex shrink-0 items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent">
  <span class="flex size-11 items-center justify-center rounded-lg bg-[#fff] p-1 shadow-sm">
    <img src="{{ asset('logo-cesmac-citec.png') }}" alt="" class="h-full w-auto">
  </span>
  <span class="flex flex-col">
    <span class="text-xl leading-none font-extrabold tracking-tight text-white">CITEC</span>
    <span class="mt-1 text-xs text-primary-100">Gerenciador de projetos</span>
  </span>
</a>
