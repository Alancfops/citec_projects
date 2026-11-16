{{-- Valor do campo, ou um traço cinza quando vazio. --}}
@if (filled($valor))
{{ $valor }}
@else
<span class="text-slate-500">—</span>
@endif
