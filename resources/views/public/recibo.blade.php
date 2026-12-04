<!DOCTYPE html>
<html lang="pt-BR">
<head>@include('partials.head')<title>Recibo {{ $charge->code() }} · {{ $charge->user->merchant_name }}</title><meta name="robots" content="noindex">
<style>@media print { body { background: #fff !important; } .no-print { display: none !important; } .ficha { border: 0 !important; } }</style></head>
<body class="min-h-screen px-4 py-8">
<main class="mx-auto max-w-md">
    <article class="ficha" aria-label="Recibo {{ $charge->code() }}">
        <div class="ficha-band ficha-band-paid"><span>Recibo de pagamento</span><span>{{ $charge->code() }}</span></div>
        <div class="px-6 pb-4 pt-6 text-center">
            <p class="font-mono text-xs uppercase tracking-wider text-muted-foreground">Valor recebido</p>
            <p class="money text-6xl">{{ \App\Support\Money::format((int) $charge->paid_amount_cents) }}</p>
            <div class="mt-5 flex justify-center"><div class="stamp text-xl" role="img" aria-label="Quitado">Quitado</div></div>
        </div>
        <div class="picote"></div>
        <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 p-6 text-sm">
            <dt class="text-muted-foreground">Recebedor</dt><dd class="text-right font-semibold">{{ $charge->user->merchant_name }}</dd>
            <dt class="text-muted-foreground">Pagador</dt><dd class="text-right font-semibold">{{ $charge->payer_name }}</dd>
            <dt class="text-muted-foreground">Referente a</dt><dd class="text-right">{{ $charge->description }}</dd>
            <dt class="text-muted-foreground">Valor da cobrança</dt><dd class="text-right">{{ $charge->amount() }}</dd>
            <dt class="text-muted-foreground">Pago em</dt><dd class="text-right">{{ $charge->paid_at->format('d/m/Y H:i') }}</dd>
            <dt class="text-muted-foreground">Identificador (txid)</dt><dd class="break-all text-right font-mono text-xs">{{ $charge->txid }}</dd>
        </dl>
        <p class="border-t border-dashed border-input px-6 py-4 text-xs text-muted-foreground">Recibo de demonstração. Nenhum dinheiro real foi movimentado e este documento não tem valor fiscal.</p>
    </article>
    <div class="no-print mt-4 flex gap-2">
        <a href="{{ route('public.recibo.pdf', $charge->public_token) }}" class="btn btn-primary flex-1">@include('partials.icon', ['name' => 'download', 'class' => 'size-4']) Baixar PDF</a>
        <button type="button" onclick="window.print()" class="btn btn-outline">@include('partials.icon', ['name' => 'print', 'class' => 'size-4']) Imprimir</button>
        <a href="{{ route('public.ficha', $charge->public_token) }}" class="btn btn-outline">Voltar</a>
    </div>
</main>
</body>
</html>
