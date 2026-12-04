<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head')
    <title>@yield('title') · Quita</title>
</head>
<body class="min-h-screen lg:grid lg:grid-cols-[45fr_55fr]">
<aside class="relative hidden overflow-hidden bg-ink-surface text-ink-surface-foreground lg:block" aria-hidden="true">
    <a href="{{ route('landing') }}" tabindex="-1" class="absolute left-10 top-10 flex items-center gap-3 text-xl font-bold"><img src="/brand/mark-dark.svg" alt="" class="size-9" width="36" height="36">Quita</a>
    <div style="--picote-bg: var(--q-ink-surface); --picote-border: var(--q-ink-surface)" class="absolute left-1/2 top-1/2 w-[310px] -translate-x-1/2 -translate-y-1/2 -rotate-3 rounded-md bg-card text-foreground">
        <div class="ficha-band ficha-band-open rounded-t-md"><span>@yield('band', 'Aguardando pagamento')</span><span>@yield('band_code', '#0042')</span></div>
        @hasSection('ficha')
            @yield('ficha')
        @else
            <div class="px-5 pb-4 pt-5">
                <p class="font-mono text-[11px] uppercase tracking-wider text-muted-foreground">Valor a pagar</p>
                <p class="money text-5xl">R$ 25,00</p>
                <p class="mt-1 text-sm text-muted-foreground">Serviço avulso</p>
            </div>
            <div class="picote"></div>
            <div class="p-5">{!! \App\Support\PixBrCode::toSvg(trim(file_get_contents(base_path('fixtures/pix-payload-demo.txt')))) !!}</div>
        @endif
    </div>
    <p class="absolute inset-x-10 bottom-10 text-sm text-ink-surface-muted">@yield('aside-note', 'Cobrou. Quitou. Demonstração: nenhum dinheiro real.')</p>
</aside>
<main class="flex min-h-screen items-center justify-center px-6 py-12 lg:bg-background">
    <div class="w-full max-w-sm">
        <a href="{{ route('landing') }}" class="mb-10 flex items-center gap-2 lg:hidden"><img src="/brand/mark-light.svg" alt="" class="size-9" width="36" height="36"><span class="text-xl font-bold tracking-tight">Quita</span></a>
        @yield('content')
    </div>
</main>
@include('partials.toast')
</body>
</html>
