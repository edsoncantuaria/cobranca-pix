@php
    /** @var \App\Models\Charge $charge */
    $now = $charge->statusNow();
    $bandClass = ['aberta' => 'ficha-band-open', 'paga' => 'ficha-band-paid', 'expirada' => 'ficha-band-expired'][$now];
    $bandText = ['aberta' => 'Aguardando pagamento', 'paga' => 'Pago (demo)', 'expirada' => 'Vencida'][$now];
@endphp
<article class="ficha" aria-label="Ficha de cobrança {{ $charge->code() }}">
    <div class="ficha-band {{ $bandClass }}">
        <span>{{ $bandText }}</span>
        <span>{{ $charge->paid_at ? $charge->paid_at->format('H:i') : $charge->code() }}</span>
    </div>
    <div class="px-6 pb-6 pt-6 text-center">
        <p class="font-mono text-xs uppercase tracking-wider text-muted-foreground">{{ $now === 'paga' ? 'Valor pago' : 'Valor a pagar' }}</p>
        <p class="money text-5xl sm:text-6xl">{{ $now === 'paga' ? \App\Support\Money::format((int) $charge->paid_amount_cents) : $charge->amount() }}</p>
        <p class="mt-2 text-lg">{{ $charge->description }}</p>
        <p class="text-sm text-muted-foreground">{{ $charge->payer_name }} · vence {{ $charge->due_on->format('d/m/Y') }}</p>

        @if ($now === 'paga')
            <div class="mt-6 flex justify-center"><div class="stamp text-xl" role="img" aria-label="Quitado">Quitado</div></div>
        @else
            <div class="mx-auto mt-6 w-56 max-w-full rounded-md border border-border bg-card p-2" role="img" aria-label="QR Code da cobrança {{ $charge->code() }}">{!! \App\Support\PixBrCode::toSvg($charge->payload) !!}</div>
            <p class="mt-2 text-sm text-muted-foreground">Aponte a câmera do app do seu banco.</p>
        @endif
    </div>
    @if ($now !== 'paga')
        <div class="picote"></div>
        <div class="p-6" x-data="copyCode(@js($charge->payload))">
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
