<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <title>{{ $titulo }}</title>
  {{-- PDF da aba Publicações (dompdf, paisagem): mesmo cabeçalho do PDF do quadro (exportacao/cabecalho). Cada
       situação vira uma pílula com as cores dos grupos da tela (publicado verde, problema laranja, o resto
       cinza) e o mesmo texto do Excel (rotuloCompleto): "Recusado (motivo)"; no registro, o número quando
       registrado. --}}
  <style>
    @page { margin: 22px 26px 34px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #18181b; }
    table.cabecalho { width: 100%; border-collapse: collapse; border-bottom: 3px solid #4A6296; }
    .cabecalho td { padding: 0 0 8px; vertical-align: middle; }
    .cesmac { height: 30px; }
    .citec { height: 38px; }
    h1 { font-size: 15px; margin: 0; color: #1C3569; text-align: center; }
    .sub { text-align: center; color: #52525b; font-size: 8px; margin-top: 3px; }
    table.projetos { width: 100%; border-collapse: collapse; margin-top: 12px; }
    .projetos thead { display: table-header-group; }
    .projetos th { background: #4A6296; color: #fff; text-align: left; font-size: 8px; padding: 6px 5px; }
    .projetos td { padding: 6px 5px; border-bottom: 1px solid #e4e4e7; vertical-align: top; }
    .projetos tbody tr:nth-child(even) td { background: #F5F7FC; }
    .nome { font-weight: bold; }
    .vazio { color: #a1a1aa; }
    .semestre { white-space: nowrap; }
    .pilula { border-radius: 4px; padding: 1px 4px; font-weight: bold; font-size: 8px; line-height: 1.6; }
    .publicado { background: #f0fdf4; color: #15803d; }
    .problema { background: #fff7ed; color: #c2410c; }
    .neutro { background: #f4f4f5; color: #52525b; }
    .rodape { position: fixed; bottom: -20px; left: 0; font-size: 7px; color: #71717a; }
  </style>
</head>
<body>
  @include('exportacao.cabecalho')

  <table class="projetos">
    <thead>
      <tr>
        <th style="width: 30%">Projeto</th>
        <th>Semestre</th>
        <th>Android</th>
        <th>iOS</th>
        <th>Web</th>
        <th>Registro</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($projetos as $projeto)
        <tr>
          <td class="nome">{{ $projeto->nome }}</td>
          <td class="semestre">{{ $projeto->quadro->semestre }}</td>
          @foreach (['android', 'ios', 'web', 'registro'] as $campo)
            @php
              $publicacao = $projeto->publicacao;
              $valor = $publicacao?->{$campo};
              $grupo = match ($valor) {
                  'sim', 'registrado' => 'publicado',
                  'recusado', 'incompativel', 'suspenso', 'abandonado' => 'problema',
                  default => 'neutro',
              };
            @endphp
            <td>
              @if ($valor === null)
                <span class="vazio">—</span>
              @else
                <span class="pilula {{ $grupo }}">{{ $publicacao->rotuloCompleto($campo) }}</span>
              @endif
            </td>
          @endforeach
        </tr>
      @endforeach
    </tbody>
  </table>

  <div class="rodape">Gerado em {{ now()->format('d/m/Y \à\s H:i') }}</div>
</body>
</html>
