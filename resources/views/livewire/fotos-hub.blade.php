@use('App\Models\FotoHub')
@php
  $aceita = collect(FotoHub::EXTENSOES)->map(fn ($extensao) => ".{$extensao}")->implode(',');
  $limite = (FotoHub::MAXIMO_KB / 1024).' MB';
  $errosFotos = collect($errors->get('fotos'))->merge(collect($errors->get('fotos.*'))->flatten())->unique()->values();
  $erroLogo = $errors->first('logo');
  $falta = array_values(array_filter([
      $registrado ? null : 'registro no INPI concluído',
      $logoAtual ? null : 'logo',
      $galeria->isEmpty() ? 'ao menos uma foto' : null,
  ]));
  $faltaTexto = count($falta) > 1 ? implode(', ', array_slice($falta, 0, -1)).' e '.end($falta) : ($falta[0] ?? '');
  $botaoTracejado = 'relative cursor-pointer rounded-md border border-dashed border-primary-300 px-2.5 py-1 text-xs font-semibold text-primary hover:bg-primary-50 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary';
  $acaoPequena = 'cursor-pointer rounded-md px-2 py-1 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-primary';
@endphp
{{-- Fotos do Hub de Aplicativos (janela do projeto concluído): a logo e até 10 prints da galeria, que o site
     do Hub mostra quando o projeto está lá. Escolher o arquivo já envia; não há botão de salvar. --}}
<section id="fotos-hub-{{ $projeto->id }}" aria-labelledby="fotos-hub-titulo-{{ $projeto->id }}" class="rounded-lg border border-slate-200 bg-white p-4">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <h3 id="fotos-hub-titulo-{{ $projeto->id }}" class="text-sm font-semibold text-slate-900">Fotos do Hub de Aplicativos</h3>
    @if ($noHub)
      <span data-no-hub class="inline-flex items-center gap-1.5 rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">
        <svg aria-hidden="true" class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3.5 8.5 3 3 6-7"/></svg>
        Aparece no Hub de Aplicativos
      </span>
    @endif
  </div>

  @unless ($noHub)
    <p data-falta class="mt-1.5 text-sm text-slate-700">Para aparecer no Hub falta: <strong class="font-semibold text-slate-900">{{ $faltaTexto }}</strong>.</p>
  @endunless
  <p class="mt-1 text-xs text-slate-600">As fotos ficam públicas no site do Hub. Imagens {{ implode(', ', array_map(fn ($e) => ".{$e}", FotoHub::EXTENSOES)) }} de até {{ $limite }}.</p>

  <p wire:loading wire:target="fotos,logo" role="status" class="mt-1.5 text-xs text-slate-600">Enviando fotos…</p>

  {{-- Logo --}}
  <div class="mt-4 flex items-center gap-3">
    @if ($logoAtual)
      <img src="{{ route('fotos-hub.show', $logoAtual) }}" alt="Logo de {{ $projeto->nome }}" data-logo
           class="size-16 shrink-0 rounded-md border border-slate-200 bg-slate-50 object-contain" loading="lazy" decoding="async">
    @else
      <span aria-hidden="true" class="grid size-16 shrink-0 place-items-center rounded-md border border-dashed border-slate-300 bg-slate-50 text-slate-500">
        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="3.5" width="17" height="17" rx="2.5"/><circle cx="9" cy="9" r="1.75"/><path d="m20.5 15-4.5-4.5L5.5 20.5"/></svg>
      </span>
    @endif
    <div class="min-w-0">
      <p class="text-sm font-semibold text-slate-900">Logo</p>
      <p class="text-xs text-slate-600">{{ $logoAtual ? 'Imagem quadrada fica melhor.' : 'Nenhuma logo enviada.' }}</p>
      <div class="mt-1 flex flex-wrap gap-1.5">
        <label for="fotos-hub-logo-{{ $projeto->id }}" class="{{ $botaoTracejado }}">
          {{ $logoAtual ? 'Trocar logo' : 'Enviar logo' }}
          <input type="file" id="fotos-hub-logo-{{ $projeto->id }}" wire:model="logo" accept="{{ $aceita }}" class="sr-only"
                 @if ($erroLogo) aria-invalid="true" aria-describedby="fotos-hub-erro-logo-{{ $projeto->id }}" @endif>
        </label>
        @if ($logoAtual)
          <button type="button" wire:click="remover({{ $logoAtual->id }})"
                  data-confirmar-titulo="Remover logo?" data-confirmar-botao="Remover" data-confirmar-perigo
                  data-confirmar="A logo de “{{ $projeto->nome }}” é apagada; sem logo, o projeto não aparece no Hub. Não dá para desfazer."
                  class="text-slate-600 hover:bg-red-50 hover:text-red-700 {{ $acaoPequena }}">Remover<span class="sr-only"> logo</span></button>
        @endif
      </div>
    </div>
  </div>
  @if ($erroLogo)
    <p id="fotos-hub-erro-logo-{{ $projeto->id }}" class="mt-1.5 text-xs font-medium text-red-600">{{ $erroLogo }}</p>
  @endif

  {{-- Galeria --}}
  <div class="mt-4 border-t border-slate-100 pt-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <p class="text-sm font-semibold text-slate-900">Galeria <span data-contador class="ml-1 text-xs font-medium text-slate-600 tabular-nums">{{ $galeria->count() }} de {{ FotoHub::MAXIMO_GALERIA }}</span></p>
      @if ($restantes > 0)
        <label for="fotos-hub-fotos-{{ $projeto->id }}" class="{{ $botaoTracejado }}">
          + Fotos
          <input type="file" id="fotos-hub-fotos-{{ $projeto->id }}" wire:model="fotos" accept="{{ $aceita }}" multiple class="sr-only"
                 @if ($errosFotos->isNotEmpty()) aria-invalid="true" aria-describedby="fotos-hub-erro-fotos-{{ $projeto->id }}" @endif>
        </label>
      @else
        <span class="text-xs text-slate-600">Galeria cheia</span>
      @endif
    </div>

    @if ($errosFotos->isNotEmpty())
      <ul id="fotos-hub-erro-fotos-{{ $projeto->id }}" class="mt-1.5 space-y-0.5 text-xs font-medium text-red-600">
        @foreach ($errosFotos as $erro)
          <li wire:key="fotos-hub-erro-{{ $loop->index }}">{{ $erro }}</li>
        @endforeach
      </ul>
    @endif

    @if ($galeria->isEmpty())
      <p class="mt-1.5 text-sm text-slate-500">Nenhuma foto. Envie até {{ FotoHub::MAXIMO_GALERIA }} prints do app (celular ou web), de até {{ $limite }} cada.</p>
    @else
      {{-- Prints de celular (em pé) e de web (deitados) no mesmo quadro: object-contain sobre fundo claro. --}}
      <ul class="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-4">
        @foreach ($galeria as $foto)
          <li id="foto-hub-{{ $foto->id }}" wire:key="foto-hub-{{ $foto->id }}" class="relative">
            <img src="{{ route('fotos-hub.show', $foto) }}" alt="Foto {{ $loop->iteration }} de {{ $projeto->nome }}"
                 class="aspect-[3/4] w-full rounded-md border border-slate-200 bg-slate-100 object-contain" loading="lazy" decoding="async">
            <button type="button" wire:click="remover({{ $foto->id }})"
                    data-confirmar-titulo="Remover foto?" data-confirmar-botao="Remover" data-confirmar-perigo
                    data-confirmar="A foto {{ $loop->iteration }} sai da galeria do Hub e o arquivo é apagado. Não dá para desfazer."
                    class="absolute top-1 right-1 grid size-7 cursor-pointer place-items-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-sm hover:bg-red-50 hover:text-red-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
              <svg aria-hidden="true" class="size-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m4 4 8 8M12 4l-8 8"/></svg>
              <span class="sr-only">Remover foto {{ $loop->iteration }}</span>
            </button>
          </li>
        @endforeach
      </ul>
    @endif
  </div>
</section>
