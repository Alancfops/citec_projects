@php
  $aceita = collect(\App\Models\Anexo::EXTENSOES)->map(fn ($extensao) => ".{$extensao}")->implode(',');
  $limite = (\App\Models\Anexo::MAXIMO_KB / 1024).' MB';
  $erroArquivo = $errors->first('arquivo') ?: $errors->first('substituto');
  $mexeNosAnexos = Gate::allows('anexos');
  $acaoPequena = 'cursor-pointer rounded-md px-2 py-1 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-primary';
@endphp
{{-- Anexos do projeto (janela do projeto). "Arquivo" e "Substituir" (num arquivo) abrem a escolha do
     arquivo e anexam/trocam assim que o envio termina; o link usa um balão por cima do conteúdo. Nada
     aqui empurra a janela: ela só cresce com os anexos em si. --}}
<section id="anexos-projeto-{{ $projeto->id }}" aria-labelledby="anexos-titulo-{{ $projeto->id }}" class="rounded-lg border border-slate-200 bg-white p-4">
  <div class="relative flex flex-wrap items-center justify-between gap-2">
    <h3 id="anexos-titulo-{{ $projeto->id }}" class="text-sm font-semibold text-slate-900">Anexos</h3>
    @can('anexos')
    <div class="flex gap-1.5">
      <label for="anexo-arquivo-{{ $projeto->id }}"
             class="relative cursor-pointer rounded-md border border-dashed border-primary-300 px-2.5 py-1 text-xs font-semibold text-primary hover:bg-primary-50 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary">
        + Arquivo
        <input type="file" id="anexo-arquivo-{{ $projeto->id }}" wire:model="arquivo" accept="{{ $aceita }}" class="sr-only"
               @if ($erroArquivo) aria-invalid="true" aria-describedby="anexo-erro-{{ $projeto->id }}" @endif>
      </label>
      <button type="button" wire:click="{{ $formularioLink && ! $substituindo ? 'cancelar' : 'abrirLink' }}"
              aria-expanded="{{ $formularioLink && ! $substituindo ? 'true' : 'false' }}" aria-controls="anexo-link-{{ $projeto->id }}"
              class="cursor-pointer rounded-md border border-dashed border-primary-300 px-2.5 py-1 text-xs font-semibold text-primary hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">+ Link</button>
    </div>
    @endcan

    @if ($formularioLink && ! $substituindo)
      @include('anexos.formulario-link')
    @endif
  </div>

  <p wire:loading wire:target="arquivo,substituto" role="status" class="mt-1.5 text-xs text-slate-600">Enviando arquivo…</p>
  @if ($erroArquivo)
    <p id="anexo-erro-{{ $projeto->id }}" class="mt-1.5 text-xs font-medium text-red-600">{{ $erroArquivo }}</p>
  @endif

  @if ($anexos->isEmpty())
    <p class="mt-1.5 text-sm text-slate-500">Nenhum anexo. PDFs e documentos até {{ $limite }}, ou links.</p>
  @else
    <ul class="mt-1.5 divide-y divide-slate-100">
      @foreach ($anexos as $anexo)
        <li id="anexo-{{ $anexo->id }}" wire:key="anexo-{{ $anexo->id }}" class="relative flex flex-wrap items-center gap-x-3 gap-y-1 py-2">
          <span aria-hidden="true" class="grid h-6 min-w-10 shrink-0 place-items-center rounded px-1 text-[0.625rem] font-extrabold {{ $anexo->ehLink() ? 'bg-primary-50 text-primary-700' : 'bg-slate-100 text-slate-600' }}">{{ $anexo->rotuloTipo() }}</span>
          <div class="min-w-0 flex-1 basis-40">
            @if ($anexo->ehLink())
              <a href="{{ $anexo->url }}" target="_blank" rel="noopener noreferrer"
                 class="block truncate rounded text-sm font-semibold text-primary hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ $anexo->rotulo() }}<span class="sr-only"> (link, abre em outra aba)</span></a>
              @if ($anexo->nome)
                <p class="truncate text-xs text-slate-500">{{ $anexo->url }}</p>
              @endif
            @else
              <a href="{{ route('anexos.show', $anexo) }}" target="_blank"
                 class="block truncate rounded text-sm font-semibold text-primary hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ $anexo->rotulo() }}</a>
              @if ($anexo->apelido)
                <p class="truncate text-xs text-slate-500">{{ $anexo->nome }}</p>
              @endif
              <p class="text-xs text-slate-500">
                @if ($anexo->id === $formularioRegistro)
                  <span data-formulario-registro class="mb-0.5 block w-fit rounded bg-primary-100 px-1.5 py-0.5 text-[0.6875rem] font-bold text-primary-700">Formulário de registro</span>
                @endif
                @if ($anexo->id === $certificado)
                  <span data-certificado-registro class="mb-0.5 block w-fit rounded bg-emerald-50 px-1.5 py-0.5 text-[0.6875rem] font-bold text-emerald-700 ring-1 ring-emerald-200">Certificado de registro</span>
                @endif
                <span class="tabular-nums">{{ $anexo->tamanhoLegivel() }}</span> · {{ $anexo->updated_at->format('d/m/Y') }}
              </p>
            @endif
          </div>
          {{-- O certificado de registro só muda com a permissão do registro (o servidor também recusa). --}}
          @if ($mexeNosAnexos && ($anexo->id !== $certificado || $mexeNoCertificado))
          {{-- No celular as ações descem para uma linha própria, à direita, em vez de espremer o nome. --}}
          <div class="ml-auto flex shrink-0 gap-0.5">
            @if ($anexo->ehArquivo())
              <button type="button" wire:click="apelidar({{ $anexo->id }})" aria-controls="anexo-apelido-{{ $anexo->id }}"
                      aria-expanded="{{ $apelidando === $anexo->id ? 'true' : 'false' }}"
                      class="text-primary hover:bg-primary-50 {{ $acaoPequena }}">Apelidar<span class="sr-only"> {{ $anexo->rotulo() }}</span></button>
              {{-- Escolher o arquivo novo já troca: marca este anexo no servidor e então envia. --}}
              <label for="anexo-substituto-{{ $anexo->id }}" class="relative text-primary hover:bg-primary-50 focus-within:outline-2 focus-within:outline-primary {{ $acaoPequena }}">
                Substituir<span class="sr-only"> {{ $anexo->rotulo() }}</span>
                <input type="file" id="anexo-substituto-{{ $anexo->id }}" accept="{{ $aceita }}" class="sr-only"
                       x-data x-on:change="const arquivo = $event.target.files[0]; $event.target.value = ''; if (arquivo) $wire.substituir({{ $anexo->id }}).then(() => $wire.upload('substituto', arquivo))">
              </label>
            @else
              <button type="button" wire:click="substituir({{ $anexo->id }})" aria-controls="anexo-link-{{ $projeto->id }}"
                      class="text-primary hover:bg-primary-50 {{ $acaoPequena }}">Substituir<span class="sr-only"> {{ $anexo->rotulo() }}</span></button>
            @endif
            <button type="button" wire:click="remover({{ $anexo->id }})"
                    data-confirmar-titulo="Remover anexo?" data-confirmar-botao="Remover" data-confirmar-perigo
                    data-confirmar="“{{ $anexo->rotulo() }}” sai dos anexos do projeto{{ $anexo->ehArquivo() ? ' e o arquivo é apagado' : '' }}. Não dá para desfazer."
                    class="text-slate-600 hover:bg-red-50 hover:text-red-700 {{ $acaoPequena }}">Remover<span class="sr-only"> {{ $anexo->rotulo() }}</span></button>
          </div>
          @endif

          @if ($formularioLink && $substituindo === $anexo->id)
            @include('anexos.formulario-link')
          @endif
          @if ($apelidando === $anexo->id)
            @include('anexos.formulario-apelido')
          @endif
        </li>
      @endforeach
    </ul>
  @endif
</section>
