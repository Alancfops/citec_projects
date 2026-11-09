{{-- Ícone, fonte, CSS/JS e estilos do Livewire: iguais no sistema e no modo apresentação. --}}
<link rel="icon" href="{{ asset('logo-cesmac-citec.svg') }}" type="image/svg+xml">
<link rel="alternate icon" href="{{ asset('logo-cesmac-citec.png') }}" type="image/png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap">
@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
