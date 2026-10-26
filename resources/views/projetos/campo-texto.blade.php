{{-- Campo de texto do formulário com rótulo, dica e erro ligados por aria-describedby. --}}
@php $erro = $errors->first($campo); @endphp
<div class="space-y-1.5">
  <label for="{{ $campo }}" class="rotulo-campo {{ $erro ? 'text-red-600' : '' }}">{{ $rotulo }}</label>
  <input type="text" id="{{ $campo }}" wire:model="{{ $campo }}" value="{{ $valor }}" @required($campo === 'nome')
         @if ($erro) aria-invalid="true" @endif
         @if ($erro || ($dica ?? null)) aria-describedby="{{ $campo }}_ajuda" @endif
         {!! $atributos ?? '' !!}{{-- atributos Alpine fixos dos templates, nunca dado do usuário --}}
         class="campo {{ $erro ? 'campo-com-erro' : '' }}">
  @if ($erro)
    <p id="{{ $campo }}_ajuda" class="text-xs font-medium text-red-600">{{ $erro }}</p>
  @elseif ($dica ?? null)
    <p id="{{ $campo }}_ajuda" class="text-xs text-slate-500">{{ $dica }}</p>
  @endif
</div>
