@if (session('alerta'))
  <div role="alert" class="px-4 pt-4 sm:px-8">
    <p class="rounded-md bg-accent-100 px-4 py-2 text-sm text-accent-900">{{ session('alerta') }}</p>
  </div>
@endif
@if (session('aviso'))
  <div role="status" class="px-4 pt-4 sm:px-8">
    <p class="rounded-md bg-primary-100 px-4 py-2 text-sm text-primary-700">{{ session('aviso') }}</p>
  </div>
@endif
