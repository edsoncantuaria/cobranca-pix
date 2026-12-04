<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head')
    <title>{{ $title }} · Quita</title>
    <meta name="robots" content="noindex">
</head>
<body class="grid min-h-screen place-items-center px-4 py-10">
<main class="w-full max-w-md">
    <a href="{{ url('/') }}" class="mb-6 flex items-center justify-center gap-2.5"><img src="/brand/mark-light.svg" alt="" class="size-9" width="36" height="36"><span class="text-xl font-bold tracking-tight">Quita</span></a>
    <section class="ficha p-8 text-center" aria-labelledby="erro-titulo">
        <div class="flex items-center justify-between border-b border-dashed border-input pb-4 font-mono text-xs uppercase tracking-wider text-muted-foreground">
            <span>Código</span>
            <span class="rounded-sm px-2.5 py-1 text-base font-bold {{ $tone === 'danger' ? 'bg-destructive text-white' : 'bg-amber text-amber-foreground' }}">{{ $code }}</span>
        </div>
        <div class="mx-auto mt-8 w-44" aria-hidden="true">
            @if ($tone === 'danger')
                <div class="overflow-hidden rounded-sm border border-foreground bg-card text-left">
                    <div class="bg-destructive px-3 py-1.5 font-mono text-[10px] font-bold uppercase tracking-wider text-white">Falha no sistema</div>
                    <div class="space-y-2 p-3"><div class="h-2 w-3/4 rounded-sm bg-muted"></div><div class="h-2 w-1/2 rounded-sm bg-muted"></div><div class="mt-3 border-t border-dashed border-input pt-2 font-mono text-[10px] text-muted-foreground">REF {{ $code }}</div></div>
                </div>
            @else
                <div class="text-left">
                    <div class="rounded-t-sm border border-b-0 border-foreground bg-card p-3"><div class="h-2.5 w-1/2 rounded-sm bg-foreground"></div><div class="mt-2 h-2 w-3/4 rounded-sm bg-muted"></div></div>
                    <div class="border-t border-dashed border-input"></div>
                    <div class="translate-x-1 rotate-2 rounded-b-sm border border-t-0 border-foreground bg-card p-3"><div class="h-2 w-2/3 rounded-sm bg-muted"></div><div class="mt-2 font-mono text-[10px] text-muted-foreground">---/---</div></div>
                </div>
            @endif
        </div>
        <h1 id="erro-titulo" class="mt-8 text-3xl font-bold tracking-tight">{{ $title }}</h1>
        <p class="mt-2 text-muted-foreground">{{ $text }}</p>
        <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-center">
            <a href="{{ $href ?? url('/') }}" class="btn btn-primary">{{ $action ?? 'Voltar ao início' }}</a>
            @isset($retry)<button type="button" onclick="location.reload()" class="btn btn-outline">Tentar de novo</button>@endisset
        </div>
    </section>
    <p class="mt-4 text-center font-mono text-xs text-muted-foreground">Quita · demonstração, nenhum dinheiro real</p>
</main>
</body>
</html>
