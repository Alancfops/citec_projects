<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <title>{{ $titulo }}</title>
  {{-- PDF do Painel de dados (dompdf, A4 retrato: o @page size abaixo vence o papel deitado de pdfDaView). O
       dompdf não roda JS, então os gráficos da tela viram barras em tabela: rótulo à esquerda, barra com
       largura = fração do maior valor do bloco (de 0 a 0.84 da faixa, para sobrar lugar ao número) e o número
       logo depois da ponta, como na tela. A taxa usa a escala de 0 a 100%. Cores = as da tela (marca CITEC:
       primary #1D4ED8, emerald-600, slate-500, accent). Recebe (App\Planilhas\PainelExportado::dadosPdf()):
       $titulo, $resumo, $filtro, $geradoEm, $numeros, $blocos (chave, titulo, colunas, linhas com chave,
       rotulo, valores e fracoes) e $notaTaxa (texto ou null). --}}
  @php
    $faixa = 84; // % da célula da barra que a barra cheia ocupa; o resto é do número.
    $cores = ['primaria' => '#1D4ED8', 'verde' => '#059669', 'cinza' => '#64748B', 'amarelo' => '#FACC15'];
    // As mesmas da tela ($corStatus em livewire/painel-dados).
    $corStatus = ['em_andamento' => 'primaria', 'concluido' => 'verde', 'nao_finalizado' => 'cinza', 'nao_iniciado' => 'amarelo'];
    $subtitulos = [
        'status' => null,
        'areas' => 'Curso ou setor que pediu o projeto',
        'semestres' => 'Total e concluídos'.($filtro !== 'Todos os semestres' ? ', em todos os semestres' : ''),
        'finalidades' => 'Para que o projeto foi feito',
        'taxa' => 'Concluídos ÷ projetos do semestre, de 0 a 100%'.($filtro !== 'Todos os semestres' ? ', em todos os semestres' : ''),
    ];
    // Cor de cada barra: [linha, índice da série, posição da linha no bloco] => nome da cor.
    $corDa = fn (array $bloco, array $linha, int $serie, int $posicao) => match ($bloco['chave']) {
        'status' => $corStatus[$linha['chave']] ?? 'primaria',
        'areas' => ($numeros['areas'][$posicao]['outros'] ?? false) ? 'cinza' : 'primaria',
        'finalidades' => $linha['chave'] === \App\Models\Projeto::FILTRO_SEM_FINALIDADE ? 'cinza' : 'primaria',
        'semestres' => $serie === 0 ? 'primaria' : 'verde',
        default => 'primaria',
    };
  @endphp
  <style>
    @page { size: A4 portrait; margin: 24px 30px 36px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #0F172A; }
    table.cabecalho { width: 100%; border-collapse: collapse; border-bottom: 3px solid #1D4ED8; }
    .cabecalho td { padding: 0 0 8px; vertical-align: middle; }
    .cesmac { height: 28px; }
    .citec { height: 36px; }
    h1 { font-size: 15px; margin: 0; color: #0F172A; text-align: center; }
    .sub { text-align: center; color: #475569; font-size: 8px; margin-top: 3px; }

    table.resumo { width: 100%; border-collapse: collapse; margin-top: 12px; }
    .resumo td.cartao { width: 49%; border: 1px solid #E2E8F0; border-top-width: 3px; padding: 7px 10px 8px; vertical-align: top; }
    .resumo .rotulo { font-size: 8px; font-weight: bold; color: #475569; }
    .resumo .valor { font-size: 20px; font-weight: bold; line-height: 1.1; margin-top: 1px; }
    .resumo .detalhe { font-size: 8px; color: #475569; margin-top: 2px; }

    .bloco { margin-top: 14px; page-break-inside: avoid; }
    h2 { font-size: 11px; margin: 0; color: #0F172A; }
    .bloco .sobre { font-size: 8px; color: #475569; margin-top: 2px; }
    .legenda { font-size: 8px; color: #475569; margin-top: 3px; }
    .amostra { display: inline-block; width: 7px; height: 7px; margin-right: 3px; }

    table.barras { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 5px; }
    .barras td { border-top: 1px solid #F1F5F9; padding: 3px 0; vertical-align: middle; }
    .barras tr:first-child td { border-top: 0; }
    .barras td.rotulo { width: 30%; padding-right: 10px; color: #334155; line-height: 1.25; word-wrap: break-word; }
    table.barra { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .barra td { border: 0; padding: 0; height: 9px; }
    .barra td.fim { padding-left: 4px; font-weight: bold; font-size: 8.5px; line-height: 9px; white-space: nowrap; }
    .barra + .barra { margin-top: 2px; }
    .nota { color: #475569; font-size: 8px; margin-top: 5px; }
    .vazio { color: #475569; padding: 8px 0; }
  </style>
</head>
<body>
  @include('exportacao.cabecalho')

  <table class="resumo">
    <tr>
      <td class="cartao" style="border-top-color: #1D4ED8">
        <div class="rotulo">Projetos</div>
        <div class="valor">{{ $numeros['total'] }}</div>
        <div class="detalhe">{{ $filtro === 'Todos os semestres' ? 'em '.$numeros['semestres'].' '.($numeros['semestres'] === 1 ? 'semestre' : 'semestres') : 'em '.str_replace('Semestre ', '', $filtro) }}</div>
      </td>
      <td style="width: 2%"></td>
      <td class="cartao" style="border-top-color: #059669">
        <div class="rotulo">Concluídos</div>
        <div class="valor">{{ $numeros['concluidos'] }}</div>
        <div class="detalhe">{{ $numeros['percentualConcluidos'] }}% do total</div>
      </td>
    </tr>
  </table>

  @foreach ($blocos as $bloco)
    @php $taxa = $bloco['chave'] === 'taxa'; @endphp
    <div class="bloco" id="bloco-{{ $bloco['chave'] }}">
      <h2>{{ $bloco['titulo'] }}</h2>
      @if ($subtitulos[$bloco['chave']] ?? null)
        <div class="sobre">{{ $subtitulos[$bloco['chave']] }}</div>
      @endif
      @if (count($bloco['colunas']) > 2)
        <div class="legenda">
          @foreach (array_slice($bloco['colunas'], 1) as $serie => $coluna)
            <span class="amostra" style="background: {{ $cores[$corDa($bloco, [], $serie, 0)] }}"></span>{{ $coluna }}&nbsp;&nbsp;&nbsp;
          @endforeach
        </div>
      @endif

      @if ($bloco['linhas'] === [])
        <div class="vazio">Nenhum semestre encerrado com projetos ainda.</div>
      @else
        <table class="barras">
          @foreach ($bloco['linhas'] as $posicao => $linha)
            <tr>
              <td class="rotulo">{{ $linha['rotulo'] }}</td>
              <td>
                @foreach ($linha['valores'] as $serie => $valor)
                  @php
                    // Taxa: escala fixa de 0 a 100%; o resto: fração do maior valor do bloco.
                    $largura = round(($taxa ? min(max($valor, 0), 100) / 100 : $linha['fracoes'][$serie]) * $faixa, 2);
                  @endphp
                  <table class="barra">
                    <tr>
                      @if ($largura > 0)
                        <td style="width: {{ $largura }}%; background: {{ $cores[$corDa($bloco, $linha, $serie, $posicao)] }}"></td>
                      @endif
                      <td class="fim" @if ($largura <= 0) style="padding-left: 0" @endif>{{ $valor }}{{ $taxa ? '%' : '' }}</td>
                    </tr>
                  </table>
                @endforeach
              </td>
            </tr>
          @endforeach
        </table>
      @endif

      @if ($taxa && $notaTaxa)
        <p class="nota">{{ $notaTaxa }}</p>
      @endif
    </div>
  @endforeach
</body>
</html>
