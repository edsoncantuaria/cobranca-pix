<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head')
    <title>@yield('title') · Quita</title>
</head>
<body class="min-h-screen lg:pl-64">
@php
    $nav = [
        ['charges.index', 'Cobranças', 'receipt', 'cobrancas*'],
        ['received', 'Recebidos', 'cash', 'recebidos'],
        ['reconciliation.index', 'Conferência', 'check', 'conferencia*'],
        ['settings.edit', 'Configurações', 'cog', 'configuracoes*'],
    ];
@endphp
<a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-[70] focus:rounded-md focus:bg-card focus:px-3 focus:py-2">Pular para o conteúdo</a>

<aside class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-border bg-card px-4 py-6 lg:flex" aria-label="Menu principal">
    <a href="{{ route('charges.index') }}" class="flex items-center gap-3 px-2">
        <img src="/brand/mark-light.svg" alt="" class="size-9" width="36" height="36">
        <span class="leading-tight"><span class="block text-xl font-bold tracking-tight">Quita</span><span class="block text-xs text-muted-foreground">{{ auth()->user()->merchant_name }}</span></span>
    </a>
    <nav class="mt-8 flex flex-col gap-1">
        @foreach ($nav as [$route, $label, $icon, $pattern])
            <a href="{{ route($route) }}" @if (request()->is($pattern)) aria-current="page" @endif
               class="flex h-11 items-center gap-3 rounded-md border-l-2 px-3 text-[15px] font-medium {{ request()->is($pattern) ? 'border-foreground bg-muted font-semibold' : 'border-transparent text-muted-foreground hover:bg-muted' }}">
                @include('partials.icon', ['name' => $icon]) {{ $label }}
            </a>
        @endforeach
    </nav>
    <div class="mt-auto border-t border-border pt-4">
        <p class="truncate px-2 text-sm font-semibold">{{ auth()->user()->name }}</p>
        <form method="POST" action="{{ route('logout') }}" class="mt-2">@csrf
            <button class="flex h-10 w-full items-center gap-2 rounded-md px-2 text-sm text-muted-foreground hover:bg-muted">@include('partials.icon', ['name' => 'out', 'class' => 'size-4']) Sair</button>
        </form>
    </div>
</aside>

<header class="sticky top-0 z-20 flex items-center justify-between border-b border-border bg-card px-4 py-3 lg:hidden">
    <a href="{{ route('charges.index') }}" class="flex items-center gap-2"><img src="/brand/mark-light.svg" alt="" class="size-8" width="32" height="32"><span class="text-lg font-bold tracking-tight">Quita</span></a>
    <span class="rounded-sm bg-amber px-2 py-0.5 font-mono text-[11px] font-bold text-amber-foreground">DEMO</span>
</header>

<main id="conteudo" class="mx-auto max-w-6xl px-4 pb-28 pt-6 lg:px-10 lg:pb-12 lg:pt-10">
    @yield('content')
</main>

@if (request()->routeIs('charges.index'))
    <a href="{{ route('charges.create') }}" class="btn btn-primary fixed bottom-20 right-4 z-30 h-12 px-5 text-base lg:hidden">@include('partials.icon', ['name' => 'plus', 'class' => 'size-5']) Nova cobrança</a>
@endif

<nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-4 border-t border-border bg-card lg:hidden" aria-label="Menu principal">
    @foreach ($nav as [$route, $label, $icon, $pattern])
        <a href="{{ route($route) }}" @if (request()->is($pattern)) aria-current="page" @endif
           class="flex flex-col items-center gap-0.5 py-2.5 text-[11px] {{ request()->is($pattern) ? 'font-bold text-foreground' : 'text-muted-foreground' }}">
            @include('partials.icon', ['name' => $icon]) {{ $label }}
        </a>
    @endforeach
</nav>

@include('partials.toast')
@include('partials.confirm-dialog')
</body>
</html>
