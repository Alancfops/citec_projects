@props(['saudacao' => 'Oi! Que bom te ver.', 'saudacoes' => []])
@php
  // Poses da estampa do lado azul (todas) e das reações do Cesmaquinho no cartão.
  $estampa = ['acenando', 'sentado', 'piscando', 'olhos-abertos', 'sono', 'maos-na-cintura', 'olhos-fechados', 'tapando-olhos'];
  $reacoes = ['olhos-abertos', 'acenando', 'tapando-olhos', 'espiando', 'maos-na-cintura', 'piscando', 'sono'];
@endphp
{{-- Moldura das telas de acesso (login, esqueci a senha, primeira senha). Computador: metade azul com a
     marca, a frase, as etapas e a estampa do Cesmaquinho; metade com o cartão. Celular: só o cartão e o
     Cesmaquinho. A saudação pode mudar com a etapa do componente ($saudacoes, chave = $wire.etapa).
     O Cesmaquinho espia por cima do cartão e reage (Alpine, só visual): acena num campo
     (a fala vem do data-fala do campo), tapa os olhos nos campos de senha (data-senha) e espia com um
     olho quando ela aparece, põe as mãos na cintura no erro ("login-erro"), pisca ao enviar e dorme
     depois de um tempo parado. --}}
<div class="grid min-h-dvh md:grid-cols-[1.05fr_1fr]"
     x-data="{
       estado: '', mostrando: false, timer: null, falaCampo: '', saudacao: @js($saudacao), saudacoes: @js((object) $saudacoes),
       get pose() {
         return { campo: 'acenando', senha: this.mostrando ? 'espiando' : 'tapando-olhos', erro: 'maos-na-cintura', ok: 'piscando', sono: 'sono' }[this.estado] ?? 'olhos-abertos';
       },
       get fala() {
         return {
           '': this.saudacoes[this.$wire.etapa] ?? this.saudacao, campo: this.falaCampo, erro: 'Ei, confere aí!', ok: 'Tudo certo, bom trabalho!',
           senha: this.mostrando ? 'Opa, tô vendo a senha!' : 'Pode digitar, não tô olhando.',
         }[this.estado] ?? '';
       },
       acordar() {
         clearTimeout(this.timer);
         this.timer = setTimeout(() => this.estado = 'sono', 12000);
         if (this.estado === 'sono') this.reagir();
       },
       reagir() {
         const foco = document.activeElement;
         const noCartao = foco && this.$refs.cartao?.contains(foco);
         if (this.estado === 'erro' && ! noCartao) return;
         if (noCartao && foco.dataset.senha !== undefined) { this.estado = 'senha'; return; }
         if (noCartao && foco.dataset.fala) { this.falaCampo = foco.dataset.fala; this.estado = 'campo'; return; }
         this.estado = '';
       },
       errou() {
         this.estado = 'erro';
         this.$refs.cartao.classList.remove('treme'); void this.$refs.cartao.offsetWidth; this.$refs.cartao.classList.add('treme');
       },
     }"
     x-init="acordar()"
     x-on:focusin="acordar(); $nextTick(() => reagir())" x-on:focusout="$nextTick(() => reagir())"
     x-on:mousemove.throttle.500ms="acordar()" x-on:keydown="acordar()"
     x-on:login-erro.window="errou()">

  <section id="lado-login" class="relative flex flex-col justify-between overflow-hidden bg-[#1D4ED8] p-8 text-white max-md:hidden lg:p-10">
    <div class="estampa-login" aria-hidden="true">
      @foreach (range(0, 98) as $i)
        <img src="{{ asset('cesmaquinho/'.$estampa[($i * 3 + intdiv($i, 9)) % count($estampa)].'.webp') }}" alt="" loading="lazy">
      @endforeach
    </div>

    <div class="relative flex items-center gap-4">
      <span class="grid size-14 place-items-center rounded-xl bg-[#fff]"><img src="{{ asset('logo-cesmac-citec.svg') }}" alt="" class="h-10 w-auto"></span>
      <div class="leading-tight">
        <p class="text-[1.6rem] font-extrabold tracking-tight">CITEC</p>
        <p class="text-sm text-white/85">Gerenciador de Projetos</p>
      </div>
    </div>

    <div class="relative max-w-xl">
      <h1 class="text-[2.25rem] leading-tight font-extrabold tracking-tight text-balance">Os projetos do semestre, da ideia ao registro.</h1>
      <p class="mt-3 text-lg text-white/90">Acompanhe cada projeto da CITEC pelas etapas, do pedido à publicação.</p>
    </div>

    <ol class="relative flex flex-wrap gap-2" aria-label="Etapas do projeto">
      @foreach (\App\Models\Etapa::ROTULOS_NOME as $rotulo)
        <li class="flex-auto rounded-md bg-white/15 px-3 py-2 whitespace-nowrap text-center text-sm font-bold first:bg-white/30 nth-2:bg-white/30">{{ $rotulo }}</li>
      @endforeach
    </ol>
  </section>

  <main class="relative flex items-center justify-center bg-slate-50 px-4 py-10">
    {{-- Claro/escuro, no canto de cima (no computador e no celular). --}}
    <div class="absolute top-3 right-3 md:top-5 md:right-5">@include('partials.alternar-tema')</div>

    {{-- --recuo = padding do cartão: o Cesmaquinho fica na linha das letras. --}}
    <div class="relative mt-28 w-full max-w-[22rem] [--recuo:1.5rem] sm:[--recuo:1.75rem] md:max-w-[25rem] md:[--recuo:2.25rem]">
      {{-- O Cesmaquinho fica atrás do cartão: só a parte de cima aparece. O balão acompanha a largura da pose. --}}
      <div id="cesmaquinho" class="cesmaquinho" data-estado="inicio" x-bind:data-estado="estado" aria-hidden="true">
        @foreach ($reacoes as $nome)
          <img data-pose="{{ $nome }}" src="{{ asset("cesmaquinho/{$nome}.webp") }}" alt="" x-bind:class="pose === '{{ $nome }}' && 'ativa'">
        @endforeach
      </div>
      <p class="fala-cesmaquinho" data-pose="olhos-abertos" x-bind:data-pose="pose" x-show="fala !== ''" x-text="fala" aria-hidden="true">{{ $saudacao }}</p>
      <p class="zzz-cesmaquinho" x-show="estado === 'sono'" x-cloak aria-hidden="true"><span>z</span><span>z</span><span>Z</span></p>

      <div id="cartao-acesso" x-ref="cartao" x-on:submit="estado = 'ok'"
           class="relative z-10 rounded-xl border border-slate-200 bg-white p-6 shadow-[0_12px_32px_rgba(15,23,43,0.08)] sm:p-7 md:p-9">
        {{ $slot }}
      </div>
    </div>
  </main>
</div>
