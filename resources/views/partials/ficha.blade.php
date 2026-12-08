@php
    /** @var \App\Models\Charge $charge */
    use App\Support\Money;
    use App\Support\PixBrCode;

    $isPublic = $public ?? false;
    $selectedInstallment = $selectedInstallment ?? null;
    $activePartial = $activePartial ?? null;
    $now = $charge->statusNow();
    $badgeMap = ['aberta' => 'open', 'parcial' => 'partial', 'paga' => 'paid', 'expirada' => 'expired'];
    $badgeClass = 'badge-'.$badgeMap[$now];

    // Alvo do QR exibido
    $qrPayload = $charge->currentPayload();
    $qrTxid = $charge->txid;
    $qrAmountCents = $charge->remainingCents() ?: $charge->amount_cents;
    $qrLabel = $now === 'paga' ? 'Valor pago' : ($charge->paidCents() > 0 ? 'Falta pagar' : 'Valor a pagar');
    $qrContext = null;
    $targetPaid = $now === 'paga';

    if ($activePartial !== null) {
        $qrPayload = $activePartial->payload;
        $qrTxid = $activePartial->txid;
        $qrAmountCents = $activePartial->amount_cents;
        $qrLabel = 'Pagamento parcial';
        $qrContext = $selectedInstallment !== null
            ? "Parte da parcela {$selectedInstallment->number}/{$charge->installments_count}"
            : 'Parte do valor restante';
        $targetPaid = false;
    } elseif ($selectedInstallment !== null) {
        $qrPayload = $selectedInstallment->currentPayload();
        $qrTxid = $selectedInstallment->txid;
        $targetPaid = $selectedInstallment->status === 'paga';
        $qrAmountCents = $targetPaid ? $selectedInstallment->paid_amount_cents : $selectedInstallment->remainingCents();
        $qrLabel = $targetPaid
            ? "Parcela {$selectedInstallment->number}/{$charge->installments_count} paga"
            : "Parcela {$selectedInstallment->number}/{$charge->installments_count}";
        $qrContext = $selectedInstallment->paid_amount_cents > 0 && ! $targetPaid
            ? 'Pago '.Money::format($selectedInstallment->paid_amount_cents).' · Falta '.Money::format($selectedInstallment->remainingCents())
            : 'Vence em '.$selectedInstallment->due_on->format('d/m/Y');
    }

    $maxPartialCents = $selectedInstallment !== null ? $selectedInstallment->remainingCents() : $charge->remainingCents();
    $halfCents = max(100, intdiv($maxPartialCents, 2));
@endphp
<article class="ficha p-6 sm:p-7" aria-label="Ficha de cobrança {{ $charge->code() }}">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="font-mono text-xs uppercase tracking-wider text-muted-foreground">{{ $qrLabel }}</p>
            <p class="money mt-1 text-5xl">{{ $now === 'paga' && $selectedInstallment === null ? Money::format($charge->paidCents()) : Money::format($qrAmountCents) }}</p>
            @if ($qrContext)
                <p class="mt-1 font-mono text-xs text-primary">{{ $qrContext }}</p>
            @endif
            <p class="mt-2 text-lg">{{ $charge->description }}</p>
            <p class="text-sm text-muted-foreground">
                {{ $charge->payer_name }}
                @if ($charge->isInstallment())
                    · {{ $charge->installments_count }}x (total {{ $charge->amount() }})
                @else
                    · vence {{ $charge->due_on->format('d/m/Y') }}
                @endif
            </p>
        </div>
        <span class="badge {{ $badgeClass }} mt-1"><span class="dot" aria-hidden="true"></span>{{ $charge->statusLabel() }}</span>
    </div>

    @if ($charge->paidCents() > 0 && $charge->remainingCents() > 0)
        <div class="mt-4 rounded-md border border-border bg-background p-3.5">
            <div class="flex items-center justify-between gap-2 text-xs font-semibold">
                <span class="text-success">Pago {{ Money::format($charge->paidCents()) }} de {{ $charge->amount() }}</span>
                <span class="font-mono text-muted-foreground">Falta {{ Money::format($charge->remainingCents()) }}</span>
            </div>
            <div class="month-bar is-filled mt-2" style="--fill: {{ $charge->progressPercent() }}%" aria-hidden="true">
                <div class="track"><div class="fill"></div></div>
            </div>
        </div>
    @endif

    @if ($targetPaid)
        <div class="mt-6 flex items-center justify-center gap-3 rounded-md bg-success-soft px-4 py-3.5" role="status">
            <svg class="draw-check" style="width: 30px; height: 30px" viewBox="0 0 26 26" aria-hidden="true"><circle cx="13" cy="13" r="12"/><path d="M8 13.5l3.2 3.2L18.5 9"/></svg>
            <span class="text-xl font-bold text-success">{{ $selectedInstallment !== null && $now !== 'paga' ? 'Parcela quitada' : 'Quitado' }}</span>
        </div>
        @if ($selectedInstallment !== null && $selectedInstallment->status === 'paga')
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('public.installment.recibo', [$charge->public_token, $selectedInstallment->number]) }}" class="btn btn-primary flex-1">Ver recibo da parcela</a>
                <a href="{{ route('public.installment.recibo.pdf', [$charge->public_token, $selectedInstallment->number]) }}" class="btn btn-outline">PDF</a>
            </div>
        @endif
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-[auto_1fr] sm:items-center">
            <div class="mx-auto w-44 max-w-full rounded-md border border-border bg-card p-2 sm:mx-0" role="img" aria-label="QR Code da cobrança {{ $charge->code() }}">{!! PixBrCode::toSvg($qrPayload) !!}</div>
            <div class="space-y-2">
                <p class="text-sm text-muted-foreground">Aponte a câmera do app do seu banco para o QR, ou use o código copia-e-cola abaixo.</p>
                @if ($activePartial !== null && $isPublic)
                    <a href="{{ route('public.ficha', array_filter(['token' => $charge->public_token, 'parcela' => $selectedInstallment?->number])) }}" class="inline-block text-xs font-semibold text-primary underline underline-offset-4">Voltar ao valor integral</a>
                @endif
            </div>
        </div>
        <div class="mt-5" x-data="copyCode(@js($qrPayload))">
            <p class="label">Código copia-e-cola</p>
            <p class="break-all rounded-md border border-border bg-background p-3 font-mono text-xs leading-relaxed" id="payload-{{ $charge->id }}">{{ $qrPayload }}</p>
            <button type="button" @click="copy()" class="btn btn-primary mt-3 w-full">
                @include('partials.icon', ['name' => 'copy', 'class' => 'size-4'])
                <span x-text="done ? 'Código copiado' : 'Copiar código'">Copiar código</span>
            </button>
            <p class="sr-only" role="status" aria-live="polite" x-text="done ? 'Código copiado para a área de transferência' : ''"></p>
        </div>

        @if ($isPublic && config('quita.demo'))
            <form method="POST" action="{{ route('public.simular', $charge->public_token) }}" class="mt-3">
                @csrf
                <input type="hidden" name="txid" value="{{ $qrTxid }}">
                <button class="btn btn-outline w-full">
                    @include('partials.icon', ['name' => 'bolt', 'class' => 'size-4'])
                    Simular pagamento deste QR ({{ Money::format($qrAmountCents) }})
                </button>
            </form>
        @endif

        @if ($isPublic && $activePartial === null && $maxPartialCents > 100)
            <div class="mt-5 border-t border-border pt-4" x-data="{ open: @js($errors->has('amount')), value: '' }">
                <button type="button" @click="open = !open" :aria-expanded="open" class="flex w-full items-center justify-between text-sm font-semibold text-foreground hover:text-primary">
                    <span>Pagar parte</span>
                    <span class="font-mono text-xs text-muted-foreground" x-text="open ? 'Fechar' : 'Metade ou outro valor'">Metade ou outro valor</span>
                </button>
                <form method="POST" action="{{ route('public.parcial', $charge->public_token) }}" x-show="open" x-cloak class="mt-3 space-y-3">
                    @csrf
                    @if ($selectedInstallment !== null)
                        <input type="hidden" name="installment_number" value="{{ $selectedInstallment->number }}">
                    @endif
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="btn btn-outline h-9 rounded-pill px-3 text-xs" @click="value = @js(number_format($halfCents / 100, 2, ',', '.'))">Metade ({{ Money::format($halfCents) }})</button>
                    </div>
                    <div>
                        <label for="partial-amount" class="label">Valor parcial (R$)</label>
                        <input id="partial-amount" name="amount" x-model="value" inputmode="decimal" autocomplete="off" required placeholder="{{ number_format($halfCents / 100, 2, ',', '.') }}" class="field h-11">
                        <p class="mt-1 text-xs text-muted-foreground">Mínimo R$ 1,00 · Máximo {{ Money::format($maxPartialCents) }}.</p>
                        @error('amount')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <button class="btn btn-outline w-full">Gerar QR para este valor</button>
                </form>
            </div>
        @endif
    @endif
</article>
