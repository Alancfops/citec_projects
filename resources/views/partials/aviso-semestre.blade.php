{{-- Faixa no topo de um semestre que não é o vigente (o da data): um que já passou ou um futuro,
     criado antes da hora. Recebe $quadro e $rotaVigente. --}}
@unless ($quadro->ehVigente())
  <p class="mb-4 rounded-md border border-accent-300 bg-accent-50 px-4 py-2 text-sm text-accent-900">
    @if ($quadro->ehFuturo())
      Você está vendo o semestre <strong>{{ $quadro }}</strong>, que ainda não começou: ele vira o vigente em {{ $quadro->inicio()->format('d/m/Y') }}.
    @else
      Você está vendo o semestre <strong>{{ $quadro }}</strong>, que já passou.
    @endif
    <a href="{{ route($rotaVigente) }}" class="font-semibold underline">Ir para o vigente</a>
  </p>
@endunless
