@extends('layouts.app')
@section('title', 'Configurações')
@section('content')
<h1 class="text-3xl font-bold tracking-tight">Configurações</h1>
<div class="mt-6 grid max-w-3xl gap-6">
    <section aria-labelledby="rec" class="rounded-md border border-border bg-card p-5 sm:p-7">
        <h2 id="rec" class="text-xl font-bold">Quem recebe</h2>
        <p class="mt-1 text-sm text-muted-foreground">Aparece no QR das próximas cobranças. Em demonstração, a chave Pix é sempre uma chave fictícia do produto.</p>
        <form method="POST" action="{{ route('settings.update') }}" class="mt-5 space-y-5">@csrf @method('PUT')
            <div><label for="merchant_name" class="label">Nome do recebedor</label><input id="merchant_name" name="merchant_name" value="{{ old('merchant_name', $user->merchant_name) }}" maxlength="25" required class="field">@error('merchant_name')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div><label for="merchant_city" class="label">Cidade</label><input id="merchant_city" name="merchant_city" value="{{ old('merchant_city', $user->merchant_city) }}" maxlength="15" required class="field">@error('merchant_city')<p class="field-error">{{ $message }}</p>@enderror</div>
            <button class="btn btn-primary">Salvar</button>
        </form>
    </section>

    <section aria-labelledby="hook" class="rounded-md border border-border bg-card p-5 sm:p-7">
        <h2 id="hook" class="text-xl font-bold">Aviso de pagamento (webhook)</h2>
        <p class="mt-1 text-sm text-muted-foreground">Cada aviso é assinado com HMAC-SHA256 e conferido contra as suas cobranças. Reenviar o mesmo <code class="font-mono text-xs">event_id</code> não duplica nada.</p>
        <p class="label mt-5">Endereço</p>
        <p class="break-all rounded-md border border-border bg-background p-3 font-mono text-xs">{{ $webhookUrl }}</p>
        <p class="label mt-4">Segredo de assinatura</p>
        <p class="break-all rounded-md border border-border bg-background p-3 font-mono text-xs" x-data="{ show: false }"><span x-show="!show">••••••••••••••••••••••••</span><span x-show="show" x-cloak>{{ $user->webhook_secret }}</span> <button type="button" class="ml-2 font-sans text-sm font-semibold underline underline-offset-4" @click="show = !show" x-text="show ? 'Ocultar' : 'Mostrar'">Mostrar</button></p>
        <pre class="mt-4 overflow-x-auto rounded-md bg-ink-surface p-4 font-mono text-xs leading-relaxed text-ink-surface-foreground">X-Quita-Signature: t=&lt;unix&gt;,v1=HMAC_SHA256("&lt;unix&gt;.&lt;corpo&gt;", segredo)
{"event_id":"abc-1","txid":"QUITA…","amount_cents":2500}</pre>
        <form method="POST" action="{{ route('settings.webhook') }}" class="mt-5" data-confirm="Renovar endereço e segredo do webhook?" data-confirm-text="O endereço e o segredo atuais param de funcionar na hora. Atualize quem envia os avisos." data-confirm-label="Renovar" data-confirm-tone="danger">@csrf
            <button class="btn btn-outline">Renovar endereço e segredo</button>
        </form>
    </section>
</div>
@endsection
