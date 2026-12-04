@extends('layouts.app')
@section('title', 'Recebidos')
@section('content')
<h1 class="text-3xl font-bold tracking-tight">Recebidos</h1>
<p class="mt-1 text-muted-foreground">Cobranças pagas e conferidas, com recibo para o pagador.</p>
@if ($charges->isEmpty())
    <div class="mt-6 rounded-md border border-dashed border-input bg-card p-10 text-center"><p class="text-lg font-semibold">Nada recebido ainda.</p><p class="mt-1 text-muted-foreground">Quando uma cobrança for paga, ela aparece aqui.</p></div>
@else
    <ul class="mt-6 divide-y divide-border overflow-hidden rounded-md border border-border bg-card">
        @foreach ($charges as $c)
            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                <div><p class="font-mono text-xs font-bold">{{ $c->code() }}</p><p class="font-medium">{{ $c->payer_name }}</p><p class="text-sm text-muted-foreground">{{ $c->description }} · {{ $c->paid_at->format('d/m/Y H:i') }}</p></div>
                <div class="flex items-center gap-4"><span class="money text-2xl text-success">{{ \App\Support\Money::format((int) $c->paid_amount_cents) }}</span>
                    <a href="{{ route('public.recibo', $c->public_token) }}" target="_blank" rel="noopener" class="btn btn-outline h-10">Recibo<span class="sr-only"> de {{ $c->code() }}</span></a></div>
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $charges->links() }}</div>
@endif
@endsection
