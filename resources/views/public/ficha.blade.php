<!DOCTYPE html>
<html lang="pt-BR">
<head>@include('partials.head')<title>Cobrança {{ $charge->code() }} · {{ $charge->user->merchant_name }}</title><meta name="robots" content="noindex"></head>
<body class="min-h-screen px-4 py-8">
@php
    use App\Support\Money;
    $badgeMap = ['aberta' => 'open', 'parcial' => 'partial', 'paga' => 'paid', 'expirada' => 'expired'];
@endphp
<main class="mx-auto max-w-md">
    <p class="mb-4 text-center text-sm text-muted-foreground">Cobrança de <strong class="text-foreground">{{ $charge->user->merchant_name }}</strong></p>
    @include('partials.toast')

    @if ($charge->isInstallment() && $charge->installments->isNotEmpty())
        <section class="ficha mb-4 p-4" aria-labelledby="parcelas-pub">
            <div class="flex items-center justify-between gap-2">
                <h1 id="parcelas-pub" class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Escolha a parcela</h1>
                <span class="font-mono text-xs text-muted-foreground">{{ $charge->installments->where('status', 'paga')->count() }}/{{ $charge->installments_count }} pagas</span>
            </div>
            <ul class="mt-3 space-y-2">
                @foreach ($charge->installments as $inst)
                    @php
                        $isSelected = $selectedInstallment !== null && $selectedInstallment->id === $inst->id;
                        $st = $inst->statusNow();
                    @endphp
                    <li>
                        <a href="{{ route('public.ficha', ['token' => $charge->public_token, 'parcela' => $inst->number]) }}"
                           @if ($isSelected) aria-current="true" @endif
                           class="flex items-center justify-between gap-3 rounded-md border px-3.5 py-2.5 text-sm transition-colors {{ $isSelected ? 'border-primary bg-success-soft/40' : 'border-border bg-card hover:bg-background' }}">
                            <span class="min-w-0">
                                <span class="block font-semibold">Parcela {{ $inst->number }}/{{ $charge->installments_count }} · {{ $inst->amount() }}</span>
                                <span class="block font-mono text-xs text-muted-foreground">
                                    Vence {{ $inst->due_on->format('d/m/Y') }}
                                    @if ($inst->paid_amount_cents > 0 && $inst->remainingCents() > 0)
                                        · Falta {{ Money::format($inst->remainingCents()) }}
                                    @endif
                                </span>
                            </span>
                            <span class="badge badge-{{ $badgeMap[$st] }}"><span class="dot" aria-hidden="true"></span>{{ $inst->statusLabel() }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @include('partials.ficha', [
        'charge' => $charge,
        'selectedInstallment' => $selectedInstallment ?? null,
        'activePartial' => $activePartial ?? null,
        'public' => true,
    ])

    @if ($charge->status === 'paga')
        <a href="{{ route('public.recibo', $charge->public_token) }}" class="btn btn-primary mt-4 w-full">Ver recibo completo</a>
    @endif

    @if ($charge->payments->isNotEmpty())
        <section class="ficha mt-4 p-4" aria-labelledby="pags-pub">
            <h2 id="pags-pub" class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Pagamentos registrados</h2>
            <ul class="mt-3 divide-y divide-border text-sm">
                @foreach ($charge->payments as $pay)
                    <li class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="font-semibold text-success">{{ $pay->amount() }}</p>
                            <p class="font-mono text-xs text-muted-foreground">
                                {{ $pay->paid_at?->format('d/m/Y H:i') }}
                                @if ($pay->installment) · Parcela {{ $pay->installment->number }}/{{ $charge->installments_count }} @endif
                            </p>
                        </div>
                        <a href="{{ route('public.payment.recibo', [$charge->public_token, $pay->public_token]) }}" class="btn btn-outline h-8 px-3 text-xs">Comprovante</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="mt-4">@include('partials.demo-notice')</div>
    <p class="mt-6 text-center text-xs text-muted-foreground">Ficha emitida com <a href="{{ route('landing') }}" class="underline underline-offset-4">Nulva</a></p>
</main>
</body>
</html>
