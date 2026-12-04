@extends('layouts.app')
@section('title', 'Cobranças')
@section('content')
@php use App\Support\Money; @endphp
<div class="flex items-center justify-between gap-3">
    <h1 class="text-3xl font-bold tracking-tight">Cobranças</h1>
    <a href="{{ route('charges.create') }}" class="btn btn-primary max-lg:hidden">@include('partials.icon', ['name' => 'plus', 'class' => 'size-4']) Nova cobrança</a>
</div>

<dl class="mt-6 grid grid-cols-2 overflow-hidden rounded-md border border-border bg-card lg:grid-cols-4">
    @foreach ([['Em aberto', $totals['open']['cents'], $totals['open']['count']], ['Pagas hoje', $totals['paidToday']['cents'], $totals['paidToday']['count']], ['Vencidas', $totals['overdue']['cents'], $totals['overdue']['count']], ['Recebido no mês', $totals['month'], null]] as $i => [$label, $cents, $count])
        <div class="border-border p-4 sm:p-5 {{ $i % 2 === 0 ? 'border-r' : '' }} {{ $i < 2 ? 'border-b lg:border-b-0' : '' }} {{ $i === 1 ? 'lg:border-r' : '' }} {{ $i === 2 ? 'lg:border-r' : '' }}">
            <dt class="text-sm text-muted-foreground">{{ $label }}</dt>
            <dd class="money mt-1 text-2xl sm:text-3xl {{ $label === 'Pagas hoje' || $label === 'Recebido no mês' ? 'text-success' : '' }} {{ $label === 'Vencidas' && $cents > 0 ? 'text-destructive' : '' }}">{{ Money::format($cents) }}@if ($count !== null) <span class="text-sm font-medium text-muted-foreground">({{ $count }})</span>@endif</dd>
        </div>
    @endforeach
</dl>

<div class="mt-6 flex flex-wrap items-center justify-between gap-3">
    <nav aria-label="Filtrar cobranças" class="-mx-1 flex gap-1 overflow-x-auto px-1 pb-1">
        @foreach (['todas' => 'Todas', 'abertas' => 'Abertas', 'pagas' => 'Pagas', 'vencidas' => 'Vencidas'] as $key => $label)
            <a href="{{ route('charges.index', array_filter(['filtro' => $key === 'todas' ? null : $key, 'q' => $q])) }}" @if ($filter === $key) aria-current="page" @endif
               class="shrink-0 rounded-md border px-3.5 py-2 text-sm {{ $filter === $key ? 'border-primary bg-primary font-semibold text-primary-foreground' : 'border-input bg-card text-muted-foreground hover:bg-muted' }}">{{ $label }}</a>
        @endforeach
    </nav>
    <form method="GET" action="{{ route('charges.index') }}" role="search" class="flex w-full gap-2 sm:w-auto">
        @if ($filter !== 'todas')<input type="hidden" name="filtro" value="{{ $filter }}">@endif
        <label for="q" class="sr-only">Buscar por nome ou descrição</label>
        <input id="q" name="q" value="{{ $q }}" placeholder="Buscar por nome ou descrição" class="field w-full sm:w-64">
        <button class="btn btn-outline" aria-label="Buscar">@include('partials.icon', ['name' => 'search', 'class' => 'size-4'])</button>
    </form>
</div>

@if ($charges->isEmpty())
    <div class="mt-6 rounded-md border border-dashed border-input bg-card p-10 text-center">
        <div class="mx-auto mb-4 grid h-24 w-40 place-items-center rounded-sm border-2 border-dashed border-input font-mono text-lg font-bold text-input" aria-hidden="true">R$ 0,00</div>
        <p class="text-lg font-semibold">{{ $q !== '' || $filter !== 'todas' ? 'Nenhuma cobrança nesse filtro.' : 'Nenhuma cobrança ainda.' }}</p>
        <p class="mt-1 text-muted-foreground">{{ $q !== '' || $filter !== 'todas' ? 'Limpe o filtro para ver todas.' : 'Gere a primeira ficha e mostre o QR ao pagador.' }}</p>
        @if ($q === '' && $filter === 'todas')<a href="{{ route('charges.create') }}" class="btn btn-primary mt-5">Gerar primeira cobrança</a>@endif
    </div>
@else
    <div class="mt-4 hidden overflow-hidden rounded-md border border-border bg-card md:block">
        <table class="w-full text-left text-sm">
            <caption class="sr-only">Lista de cobranças</caption>
            <thead class="border-b border-border text-muted-foreground"><tr>
                <th scope="col" class="px-4 py-3 font-semibold">Código</th><th scope="col" class="px-4 py-3 font-semibold">Pagador</th><th scope="col" class="px-4 py-3 font-semibold">Descrição</th>
                <th scope="col" class="px-4 py-3 text-right font-semibold">Valor</th><th scope="col" class="px-4 py-3 font-semibold">Vencimento</th><th scope="col" class="px-4 py-3 font-semibold">Status</th><th scope="col" class="px-4 py-3"><span class="sr-only">Ação</span></th>
            </tr></thead>
            <tbody>
            @foreach ($charges as $c)
                @php $s = $c->statusNow(); @endphp
                <tr class="border-b border-border last:border-0">
                    <td class="px-4 py-3 font-mono text-xs font-bold">{{ $c->code() }}</td>
                    <td class="px-4 py-3 font-medium">{{ $c->payer_name }}</td>
                    <td class="px-4 py-3 text-muted-foreground">{{ $c->description }}</td>
                    <td class="money px-4 py-3 text-right">{{ $c->amount() }}</td>
                    <td class="px-4 py-3">{{ $c->due_on->isToday() ? 'Hoje' : $c->due_on->format('d/m/Y') }}</td>
                    <td class="px-4 py-3"><span class="badge badge-{{ ['aberta' => 'open', 'paga' => 'paid', 'expirada' => 'expired'][$s] }}">{{ $c->statusLabel() }}</span></td>
                    <td class="px-4 py-3 text-right"><a href="{{ route('charges.show', $c) }}" class="font-semibold underline underline-offset-4">Abrir ficha<span class="sr-only"> {{ $c->code() }}</span></a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <ul class="mt-4 space-y-3 md:hidden">
        @foreach ($charges as $c)
            @php $s = $c->statusNow(); @endphp
            <li><a href="{{ route('charges.show', $c) }}" class="block overflow-hidden rounded-md border border-border bg-card">
                <span class="flex items-center justify-between border-b border-dashed border-input px-4 py-3"><span class="font-mono text-xs font-bold">{{ $c->code() }}</span><span class="badge badge-{{ ['aberta' => 'open', 'paga' => 'paid', 'expirada' => 'expired'][$s] }}">{{ $c->statusLabel() }}</span></span>
                <span class="block px-4 py-3">
                    <span class="money block text-3xl {{ $s === 'paga' ? 'text-success' : ($s === 'expirada' ? 'text-destructive' : '') }}">{{ $c->amount() }}</span>
                    <span class="mt-1 block font-medium">{{ $c->payer_name }} · {{ $c->description }}</span>
                    <span class="mt-1 block font-mono text-xs text-muted-foreground">{{ $s === 'paga' ? 'Pago em '.$c->paid_at?->format('d/m H:i') : ($s === 'expirada' ? 'Venceu em ' : 'Vencimento: ').($s === 'paga' ? '' : ($c->due_on->isToday() ? 'hoje' : $c->due_on->format('d/m/Y'))) }}</span>
                </span>
            </a></li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $charges->links() }}</div>
@endif
@endsection
