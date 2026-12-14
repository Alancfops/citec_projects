{{-- Cabeçalho dos PDFs (dompdf): CESMAC à esquerda, CITEC à direita, título e resumo no centro. O estilo
     (table.cabecalho, .cesmac, .citec, h1, .sub) fica no <style> de cada PDF. Recebe $titulo e $resumo. --}}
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
