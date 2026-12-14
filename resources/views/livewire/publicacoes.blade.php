{{-- Marcação provisória (Task 2, backend): funcional e mínima. O acabamento (tabela/cartões, pílulas, menu
     lateral, janela de exportar) é da Task 3 (frontend-dev). --}}
<div>
  <h1>Publicações</h1>

  <div>
    <select wire:model.live="semestre" aria-label="Semestre">
      <option value="">Todos os semestres</option>
      @foreach ($semestres as $quadroFiltro)
        <option value="{{ $quadroFiltro->id }}">{{ $quadroFiltro->semestre }}</option>
      @endforeach
    </select>
    <input type="search" wire:model.live.debounce.300ms="q" placeholder="Buscar projeto" aria-label="Buscar projeto">
    <a href="{{ route('publicacoes.exportar', ['formato' => 'pdf', 'semestre' => $semestre ?: null, 'q' => $q ?: null]) }}">PDF</a>
    <a href="{{ route('publicacoes.exportar', ['formato' => 'xlsx', 'semestre' => $semestre ?: null, 'q' => $q ?: null]) }}">Excel</a>
    <span>{{ $exportaveis }} {{ $exportaveis === 1 ? 'projeto' : 'projetos' }}</span>
  </div>

  <table>
    <thead>
      <tr><th>Projeto</th><th>Semestre</th><th>Android</th><th>iOS</th><th>Web</th><th>Registro</th><th></th></tr>
    </thead>
    <tbody>
      @forelse ($projetos as $projeto)
        <tr wire:key="publicacao-{{ $projeto->id }}">
          <td><a href="{{ route('projetos.show', $projeto) }}">{{ $projeto->nome }}</a></td>
          <td>{{ $projeto->quadro->semestre }}</td>
          @if ($editando === $projeto->id)
            @foreach (\App\Models\Publicacao::PLATAFORMAS as $plataforma => $rotuloPlataforma)
              <td>
                <select wire:model.live="form.{{ $plataforma }}" aria-label="{{ $rotuloPlataforma }}">
                  <option value="">—</option>
                  @foreach (\App\Models\Publicacao::SITUACOES as $chave => $rotulo)
                    <option value="{{ $chave }}">{{ $rotulo }}</option>
                  @endforeach
                </select>
                @if (in_array($form[$plataforma] ?? null, \App\Models\Publicacao::COM_MOTIVO, true))
                  <input type="text" wire:model="form.{{ $plataforma }}_motivo" maxlength="{{ \App\Models\Publicacao::MAXIMO_MOTIVO }}" aria-label="Motivo ({{ $rotuloPlataforma }})">
                @endif
                @error("form.{$plataforma}") <span>{{ $message }}</span> @enderror
                @error("form.{$plataforma}_motivo") <span>{{ $message }}</span> @enderror
              </td>
            @endforeach
            <td>
              <select wire:model.live="form.registro" aria-label="Registro">
                <option value="">—</option>
                @foreach (\App\Models\Publicacao::REGISTROS as $chave => $rotulo)
                  <option value="{{ $chave }}">{{ $rotulo }}</option>
                @endforeach
              </select>
              @if (($form['registro'] ?? null) === 'registrado')
                <input type="text" wire:model="form.registro_numero" maxlength="{{ \App\Models\Publicacao::MAXIMO_NUMERO }}" aria-label="Número do registro">
              @endif
              @error('form.registro') <span>{{ $message }}</span> @enderror
              @error('form.registro_numero') <span>{{ $message }}</span> @enderror
            </td>
            <td>
              <button type="button" wire:click="salvar">Salvar</button>
              <button type="button" wire:click="cancelar">Cancelar</button>
            </td>
          @else
            @foreach (array_keys(\App\Models\Publicacao::PLATAFORMAS) as $plataforma)
              <td>
                {{ $projeto->publicacao?->rotulo($plataforma) }}
                @if (filled($projeto->publicacao?->{$plataforma.'_motivo'}))
                  <small>{{ $projeto->publicacao->{$plataforma.'_motivo'} }}</small>
                @endif
              </td>
            @endforeach
            <td>{{ $projeto->publicacao?->rotulo('registro') }} {{ $projeto->publicacao?->registro_numero }}</td>
            <td><button type="button" wire:click="editar({{ $projeto->id }})">Editar</button></td>
          @endif
        </tr>
      @empty
        <tr><td colspan="7">Nenhum projeto concluído.</td></tr>
      @endforelse
    </tbody>
  </table>

  @if ($projetos->hasPages())
    <nav aria-label="Páginas">
      @foreach (\App\Support\Paginas::visiveis($projetos->currentPage(), $projetos->lastPage()) as $pagina)
        @if ($pagina === \App\Support\Paginas::SALTO)
          <span>{{ $pagina }}</span>
        @else
          <button type="button" wire:click="irParaPagina({{ $pagina }})" @if ($pagina === $projetos->currentPage()) aria-current="page" @endif>{{ $pagina }}</button>
        @endif
      @endforeach
    </nav>
  @endif
</div>
