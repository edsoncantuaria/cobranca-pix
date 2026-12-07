@php
    /** @var \App\Models\Charge $charge */
    $now = $charge->statusNow();
    $badgeClass = ['aberta' => 'badge-open', 'paga' => 'badge-paid', 'expirada' => 'badge-expired'][$now];
@endphp
<article class="ficha p-6 sm:p-7" aria-label="Ficha de cobrança {{ $charge->code() }}">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="font-mono text-xs uppercase tracking-wider text-muted-foreground">{{ $now === 'paga' ? 'Valor pago' : 'Valor a pagar' }}</p>
            <p class="money mt-1 text-5xl">{{ $now === 'paga' ? \App\Support\Money::format((int) $charge->paid_amount_cents) : $charge->amount() }}</p>
            <p class="mt-2 text-lg">{{ $charge->description }}</p>
            <p class="text-sm text-muted-foreground">{{ $charge->payer_name }} · vence {{ $charge->due_on->format('d/m/Y') }}</p>
        </div>
        <span class="badge {{ $badgeClass }} mt-1"><span class="dot" aria-hidden="true"></span>{{ $charge->statusLabel() }}</span>
    </div>

    @if ($now === 'paga')
        <div class="mt-6 flex items-center justify-center gap-3 rounded-md bg-success-soft px-4 py-3.5" role="status">
            <svg class="draw-check" style="width: 30px; height: 30px" viewBox="0 0 26 26" aria-hidden="true"><circle cx="13" cy="13" r="12"/><path d="M8 13.5l3.2 3.2L18.5 9"/></svg>
            <span class="text-xl font-bold text-success">Quitado</span>
        </div>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-[auto_1fr] sm:items-center">
            <div class="mx-auto w-44 max-w-full rounded-md border border-border bg-card p-2 sm:mx-0" role="img" aria-label="QR Code da cobrança {{ $charge->code() }}">{!! \App\Support\PixBrCode::toSvg($charge->payload) !!}</div>
            <p class="text-sm text-muted-foreground">Aponte a câmera do app do seu banco para o QR, ou use o código copia-e-cola abaixo.</p>
        </div>
        <div class="mt-5" x-data="copyCode(@js($charge->payload))">
            <p class="label">Código copia-e-cola</p>
            <p class="break-all rounded-md border border-border bg-background p-3 font-mono text-xs leading-relaxed" id="payload-{{ $charge->id }}">{{ $charge->payload }}</p>
            <button type="button" @click="copy()" class="btn btn-primary mt-3 w-full">
                @include('partials.icon', ['name' => 'copy', 'class' => 'size-4'])
                <span x-text="done ? 'Código copiado' : 'Copiar código'">Copiar código</span>
            </button>
            <p class="sr-only" role="status" aria-live="polite" x-text="done ? 'Código copiado para a área de transferência' : ''"></p>
        </div>
    @endif
</article>
