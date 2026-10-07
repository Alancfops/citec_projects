<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <title>Projetos do semestre {{ $quadro }}</title>
  {{-- PDF gerado pelo dompdf: CSS simples, cores da marca em hex (o Tailwind não chega aqui). --}}
  <style>
    @page { margin: 22px 26px 30px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #18181b; }
    .faixa { background: #4A6296; color: #fff; padding: 10px 14px; border-radius: 6px; }
    .faixa table { width: 100%; border-collapse: collapse; }
    .selo { background: #fff; border-radius: 5px; padding: 3px; width: 34px; height: 34px; text-align: center; }
    .selo img { height: 34px; }
    .marca { font-size: 15px; font-weight: bold; padding-left: 8px; }
    .marca span { display: block; font-size: 8px; font-weight: normal; color: #DAE3F5; }
    h1 { font-size: 16px; margin: 0; text-align: right; }
    .sub { text-align: right; color: #DAE3F5; font-size: 8px; margin-top: 3px; }
    table.projetos { width: 100%; border-collapse: collapse; margin-top: 12px; }
    .projetos th { background: #EEF2FA; color: #1C3569; text-align: left; font-size: 8px; padding: 6px 5px; border-bottom: 1px solid #B6C7EB; }
    .projetos td { padding: 6px 5px; border-bottom: 1px solid #e4e4e7; vertical-align: top; }
    .projetos tr:nth-child(even) td { background: #fafafa; }
    .nome { font-weight: bold; }
    .vazio { color: #a1a1aa; }
    .pilula { border-radius: 4px; padding: 1px 4px; font-weight: bold; font-size: 8px; white-space: nowrap; }
    .nao_iniciado { background: #f4f4f5; color: #52525b; }
    .em_andamento { background: #EAF9FF; color: #005C7E; }
    .concluido { background: #f0fdf4; color: #15803d; }
    .nao_finalizado { background: #fff7ed; color: #c2410c; }
    .rodape { position: fixed; bottom: -16px; left: 0; right: 0; font-size: 7px; color: #71717a; }
  </style>
</head>
<body>
  <div class="faixa">
    <table>
      <tr>
        <td style="width: 40px"><div class="selo"><img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('logo-cesmac-citec.png'))) }}" alt=""></div></td>
        <td class="marca">CITEC<span>Gerenciador de projetos, CESMAC</span></td>
        <td>
          <h1>Projetos do semestre {{ $quadro }}</h1>
          <div class="sub">{{ $projetos->count() }} {{ $projetos->count() === 1 ? 'projeto' : 'projetos' }}@if ($filtros !== ''). {{ $filtros }}@endif</div>
        </td>
      </tr>
    </table>
  </div>

  <table class="projetos">
    <thead>
      <tr>
        <th style="width: 26%">Projeto</th>
        <th>Professor/Cliente</th>
        <th>Dev(s)</th>
        <th>Curso/setor</th>
        <th>Finalidade</th>
        <th>Orientador</th>
        <th>Etapa atual</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($projetos as $projeto)
        @php $atual = $projeto->etapaAtual(); @endphp
        <tr>
          <td class="nome">{{ $projeto->nome }}</td>
          @foreach ([$projeto->professor_cliente, $projeto->devs_texto, $projeto->curso_setor_solicitante, $projeto->rotuloFinalidade(), $projeto->orientador] as $valor)
            <td>@if (filled($valor)){{ $valor }}@else<span class="vazio">—</span>@endif</td>
          @endforeach
          <td>{{ $atual ? $atual->rotuloNome() : 'Todas concluídas' }} ({{ $projeto->etapasConcluidas() }}/5)</td>
          <td><span class="pilula {{ $projeto->status }}">{{ $projeto->rotuloStatus() }}</span></td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <div class="rodape">Gerado em {{ now()->format('d/m/Y \à\s H:i') }}</div>
</body>
</html>
