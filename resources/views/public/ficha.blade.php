<!DOCTYPE html>
<html lang="pt-BR">
<head>@include('partials.head')<title>Cobrança {{ $charge->code() }} · {{ $charge->user->merchant_name }}</title><meta name="robots" content="noindex"></head>
<body class="min-h-screen px-4 py-8">
<main class="mx-auto max-w-md">
    <p class="mb-4 text-center text-sm text-muted-foreground">Cobrança de <strong class="text-foreground">{{ $charge->user->merchant_name }}</strong></p>
    @include('partials.ficha', ['charge' => $charge])
    @if ($charge->status === 'paga')
        <a href="{{ route('public.recibo', $charge->public_token) }}" class="btn btn-primary mt-4 w-full">Ver recibo</a>
    @endif
    <div class="mt-4">@include('partials.demo-notice')</div>
    <p class="mt-6 text-center text-xs text-muted-foreground">Ficha emitida com <a href="{{ route('landing') }}" class="underline underline-offset-4">Quita</a></p>
</main>
</body>
</html>
