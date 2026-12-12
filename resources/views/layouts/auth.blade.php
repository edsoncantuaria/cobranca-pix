<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head')
    <title>@yield('title') · Nulva</title>
</head>
<body class="on-field grid min-h-screen place-items-center px-4 py-10 text-field-ink">
<main class="w-full max-w-md">
    <a href="{{ route('landing') }}" class="mb-8 flex items-center justify-center gap-2.5" aria-label="Nulva, página inicial">
        <img src="/brand/mark-dark.svg" alt="" class="size-9" width="36" height="36">
        <span class="font-display text-xl font-bold tracking-tight">Nulva</span>
    </a>
    <section class="ficha p-6 sm:p-8">
        @yield('content')
    </section>
    <p class="mt-5 text-center text-sm text-field-muted">Emitiu. Conferiu. Deu baixa. Demonstração: nenhum dinheiro real.</p>
</main>
@include('partials.toast')
</body>
</html>
