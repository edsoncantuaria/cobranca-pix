<!DOCTYPE html>
<html lang="pt-BR">
<head>@include('partials.head')<title>{{ $receiptTitle }} · {{ $charge->user->merchant_name }}</title><meta name="robots" content="noindex">
<style>@media print { body { background: #fff !important; } .no-print { display: none !important; } }</style></head>
<body class="on-field min-h-screen px-4 py-8 text-field-ink">
<main class="mx-auto max-w-md">
    <article class="ficha p-6 sm:p-8" aria-label="{{ $receiptTitle }}">
        <div class="flex items-center gap-3.5">
            <span class="stamp stamp-in px-3 py-1.5 text-base"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M2.8 8.6l3.4 3.4 7-7.4" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>Quitado</span>
            <div>
                <p class="font-mono text-xs font-bold uppercase tracking-[0.14em] text-muted-foreground">{{ $receiptTitle }}</p>
                <p class="font-bold text-success">{{ $receiptSubtitle }}</p>
            </div>
        </div>
        <p class="mt-6 font-mono text-xs uppercase tracking-wider text-muted-foreground">Valor recebido</p>
        <p class="money text-5xl">{{ \App\Support\Money::format((int) $receiptAmountCents) }}</p>
        <dl class="mt-6 grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 border-t border-border pt-5 text-sm">
            <dt class="text-muted-foreground">Recebedor</dt><dd class="text-right font-semibold">{{ $charge->user->merchant_name }}</dd>
            <dt class="text-muted-foreground">Pagador</dt><dd class="text-right font-semibold">{{ $charge->payer_name }}</dd>
            <dt class="text-muted-foreground">Referente a</dt><dd class="text-right">{{ $receiptDetail }}</dd>
            <dt class="text-muted-foreground">{{ $receiptExpectedLabel }}</dt><dd class="text-right">{{ \App\Support\Money::format((int) $receiptExpectedCents) }}</dd>
            @if ($receiptRemainingCents > 0)
                <dt class="text-muted-foreground">Saldo restante da cobrança</dt><dd class="text-right font-semibold">{{ \App\Support\Money::format((int) $receiptRemainingCents) }}</dd>
            @endif
            <dt class="text-muted-foreground">Pago em</dt><dd class="text-right">{{ $receiptPaidAt?->format('d/m/Y H:i') }}</dd>
            <dt class="text-muted-foreground">Identificador (txid)</dt><dd class="break-all text-right font-mono text-xs">{{ $receiptTxid }}</dd>
        </dl>
        <p class="mt-5 border-t border-border pt-4 text-xs text-muted-foreground">Recibo de demonstração. Nenhum dinheiro real foi movimentado e este documento não tem valor fiscal.</p>
    </article>
    <div class="no-print mt-4 flex gap-2">
        <a href="{{ $receiptPdfUrl }}" class="btn btn-primary flex-1">@include('partials.icon', ['name' => 'download', 'class' => 'size-4']) Baixar PDF</a>
        <button type="button" onclick="window.print()" class="btn btn-outline">@include('partials.icon', ['name' => 'print', 'class' => 'size-4']) Imprimir</button>
        <a href="{{ route('public.ficha', $charge->public_token) }}" class="btn btn-outline">Voltar</a>
    </div>
</main>
</body>
</html>
