@extends('layouts.app')
@section('title', $charge->code())
@section('content')
@php $now = $charge->statusNow(); @endphp
<a href="{{ route('charges.index') }}" class="text-sm text-muted-foreground underline underline-offset-4">Cobranças</a>
<div class="mt-2 flex flex-wrap items-end justify-between gap-3">
    <div><p class="font-mono text-xs uppercase tracking-wider text-muted-foreground">Ficha de cobrança</p><h1 class="text-3xl font-bold tracking-tight">Cobrança {{ $charge->code() }}</h1></div>
    <div class="flex flex-wrap gap-2">
        <button type="button" x-data="copyCode(@js(route('public.ficha', $charge->public_token)))" @click="copy()" class="btn btn-outline">@include('partials.icon', ['name' => 'link', 'class' => 'size-4']) <span x-text="done ? 'Link copiado' : 'Copiar link para o pagador'">Copiar link para o pagador</span></button>
        <a href="https://wa.me/?text={{ rawurlencode(($now === 'paga' ? 'Recibo' : 'Cobrança').' '.$charge->code().' de '.auth()->user()->merchant_name.': '.route($now === 'paga' ? 'public.recibo' : 'public.ficha', $charge->public_token)) }}" target="_blank" rel="noopener" class="btn btn-outline">@include('partials.icon', ['name' => 'share', 'class' => 'size-4']) Compartilhar por WhatsApp</a>
        <form method="POST" action="{{ route('charges.duplicate', $charge) }}">@csrf<button class="btn btn-outline">@include('partials.icon', ['name' => 'copy', 'class' => 'size-4']) Duplicar</button></form>
        @if ($now === 'paga')
            <a href="{{ route('public.recibo.pdf', $charge->public_token) }}" class="btn btn-primary">@include('partials.icon', ['name' => 'download', 'class' => 'size-4']) Baixar recibo (PDF)</a>
            <a href="{{ route('public.recibo', $charge->public_token) }}" class="btn btn-outline" target="_blank" rel="noopener">Abrir recibo</a>
        @endif
    </div>
</div>
<div class="mt-4">@include('partials.demo-notice')</div>
@error('charge')<p class="field-error">{{ $message }}</p>@enderror

<div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,26rem)_1fr] lg:items-start">
    @include('partials.ficha', ['charge' => $charge])

    <div class="space-y-6">
        <section class="rounded-md border border-border bg-card p-5" aria-labelledby="andamento">
            <h2 id="andamento" class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Andamento</h2>
            <ol class="mt-4 space-y-5 border-l border-input pl-5">
                <li class="relative"><span class="absolute -left-[26px] top-1 size-3 rounded-full bg-success"></span><p class="font-semibold">Criada</p><p class="text-sm text-muted-foreground">{{ $charge->created_at->format('d/m/Y H:i') }}</p></li>
                <li class="relative"><span class="absolute -left-[26px] top-1 size-3 rounded-full {{ $now === 'paga' ? 'bg-success' : ($now === 'expirada' ? 'bg-destructive' : 'bg-amber ring-2 ring-foreground') }}"></span>
                    <p class="font-semibold">{{ $now === 'expirada' ? 'Vencida' : 'Aguardando pagamento' }}</p><p class="text-sm text-muted-foreground">Vence em {{ $charge->due_on->format('d/m/Y') }}</p></li>
                <li class="relative"><span class="absolute -left-[26px] top-1 size-3 rounded-full border-2 {{ $now === 'paga' ? 'border-success bg-success' : 'border-input bg-card' }}"></span>
                    <p class="font-semibold {{ $now === 'paga' ? 'text-success' : 'text-muted-foreground' }}">Pago (demo)</p><p class="text-sm text-muted-foreground">{{ $charge->paid_at ? $charge->paid_at->format('d/m/Y H:i').' · via '.($charge->paid_via === 'webhook' ? 'aviso do banco' : 'simulação') : 'Ainda não recebido' }}</p></li>
            </ol>
        </section>

        @if ($now === 'paga')
            <section class="rounded-md border border-border bg-card p-5" aria-labelledby="conf">
                <h2 id="conf" class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Conferência</h2>
                <dl class="mt-3 grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                    <dt class="text-muted-foreground">Esperado</dt><dd class="text-right font-semibold">{{ $charge->amount() }}</dd>
                    <dt class="text-muted-foreground">Recebido</dt><dd class="text-right font-semibold">{{ \App\Support\Money::format((int) $charge->paid_amount_cents) }}</dd>
                    <dt class="text-muted-foreground">Diferença</dt><dd class="text-right font-semibold">{{ \App\Support\Money::format((int) $charge->paid_amount_cents - $charge->amount_cents) }}</dd>
                    <dt class="text-muted-foreground">txid</dt><dd class="break-all text-right font-mono text-xs">{{ $charge->txid }}</dd>
                </dl>
            </section>
        @else
            @if (config('quita.demo'))
            <section class="rounded-md border border-border bg-card p-5" aria-labelledby="sim">
                <h2 id="sim" class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Simular pagamento (demo)</h2>
                <p class="mt-2 text-sm text-muted-foreground">Nenhum dinheiro real: isto dispara o mesmo caminho do aviso de pagamento, para você ver a conferência funcionando.</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('charges.simulate', $charge) }}">@csrf<button class="btn btn-primary">@include('partials.icon', ['name' => 'bolt', 'class' => 'size-4']) Pagar o valor exato</button></form>
                    <form method="POST" action="{{ route('charges.simulate', $charge) }}">@csrf<input type="hidden" name="diferente" value="1"><button class="btn btn-outline">Pagar valor diferente</button></form>
                </div>
            </section>
            @endif
            <form method="POST" action="{{ route('charges.destroy', $charge) }}" data-confirm="Apagar a cobrança {{ $charge->code() }}?" data-confirm-text="A ficha e o link do pagador deixam de funcionar. Isto não pode ser desfeito." data-confirm-label="Apagar cobrança" data-confirm-tone="danger">@csrf @method('DELETE')
                <button class="btn btn-outline text-destructive">@include('partials.icon', ['name' => 'trash', 'class' => 'size-4']) Apagar cobrança</button>
            </form>
        @endif
    </div>
</div>
@endsection
