<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head')
    <title>{{ $title }} · Nulva</title>
    <meta name="robots" content="noindex">
</head>
<body class="on-field grid min-h-screen place-items-center px-4 py-10 text-field-ink">
<main class="w-full max-w-md">
    <a href="{{ url('/') }}" class="mb-6 flex items-center justify-center gap-2.5"><img src="/brand/mark-dark.svg" alt="" class="size-9" width="36" height="36"><span class="font-display text-xl font-bold tracking-tight">Nulva</span></a>
    <section class="ficha p-8 text-center" aria-labelledby="erro-titulo">
        <div class="flex items-center justify-between border-b border-border pb-4 font-mono text-xs uppercase tracking-wider text-muted-foreground">
            <span>Código</span>
            <span class="rounded-[4px] px-2.5 py-1 text-base font-bold {{ ($tone ?? null) === 'danger' ? 'bg-destructive-soft text-destructive' : 'bg-success-soft text-success' }}">{{ $code }}</span>
        </div>
        <h1 id="erro-titulo" class="mt-8 text-3xl font-bold tracking-tight">{{ $title }}</h1>
        <p class="mt-2 text-muted-foreground">{{ $text }}</p>
        <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-center">
            <a href="{{ $href ?? url('/') }}" class="btn btn-primary">{{ $action ?? 'Voltar ao início' }}</a>
            @isset($retry)<button type="button" onclick="location.reload()" class="btn btn-outline">Tentar de novo</button>@endisset
        </div>
    </section>
    <p class="mt-4 text-center font-mono text-xs text-field-muted">Nulva · demonstração, nenhum dinheiro real</p>
</main>
</body>
</html>
