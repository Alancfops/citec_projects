<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <title>{{ $titulo }}</title>
  {{-- PDF gerado pelo dompdf: CSS simples, cores da marca em hex (o Tailwind não chega aqui).
       Modelo "documento institucional": CESMAC à esquerda, CITEC à direita, título no centro. --}}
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
    .pilula { border-radius: 4px; padding: 1px 4px; font-weight: bold; font-size: 8px; white-space: nowrap; }
    .nao_iniciado { background: #f4f4f5; color: #52525b; }
    .em_andamento { background: #EAF9FF; color: #005C7E; }
    .concluido { background: #f0fdf4; color: #15803d; }
    .nao_finalizado { background: #fff7ed; color: #c2410c; }
    .rodape { position: fixed; bottom: -20px; left: 0; font-size: 7px; color: #71717a; }
  </style>
</head>
<body>
  <table class="cabecalho">
    <tr>
      <td style="width: 25%"><img class="cesmac" src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('logo-cesmac.png'))) }}" alt="CESMAC"></td>
      <td>
        <h1>{{ $titulo }}</h1>
        <div class="sub">CITEC · Centro de Inovação e Tecnologia · {{ $resumo }}</div>
      </td>
      <td style="width: 25%; text-align: right"><img class="citec" src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('logo-citec-pdf.png'))) }}" alt="CITEC"></td>
    </tr>
  </table>

  <table class="projetos">
    <thead>
      <tr>
        <th style="width: 24%">Projeto</th>
        <th>Dev(s)</th>
        <th>Professor(a)</th>
        <th>Aluno solicitante</th>
        <th>Curso</th>
        <th>Orientador</th>
        <th>{{ $registro ? 'Etapa do registro' : 'Status' }}</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($projetos as $projeto)
        <tr>
          <td class="nome">{{ $projeto->nome }}</td>
          @foreach ([$projeto->devs_texto, $projeto->professor_cliente, $projeto->aluno_solicitante, $projeto->curso_setor_solicitante, $projeto->orientador] as $valor)
            <td>@if (filled($valor)){{ $valor }}@else<span class="vazio">—</span>@endif</td>
          @endforeach
          @if ($registro)
            <td>{{ $projeto->rotuloEtapaRegistro() }}</td>
          @else
            <td><span class="pilula {{ $projeto->status }}">{{ $projeto->rotuloStatus() }}</span></td>
          @endif
        </tr>
      @endforeach
    </tbody>
  </table>

  <div class="rodape">Gerado em {{ now()->format('d/m/Y \à\s H:i') }}</div>
</body>
</html>
