@extends('layouts.app')
@section('title', 'Cobranças')
@section('content')
@php use App\Support\Money; @endphp
<div class="flex items-center justify-between gap-3">
    <h1 class="text-3xl font-bold tracking-tight">Cobranças</h1>
    <a href="{{ route('charges.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus', 'class' => 'size-4']) Nova cobrança</a>
</div>

<dl class="mt-6 grid grid-cols-2 overflow-hidden rounded-md border border-border bg-card lg:grid-cols-4">
    @foreach ([['Em aberto', $totals['open']['cents'], $totals['open']['count']], ['Pagas hoje', $totals['paidToday']['cents'], $totals['paidToday']['count']], ['Vencidas', $totals['overdue']['cents'], $totals['overdue']['count']], ['Recebido no mês', $totals['month'], null]] as $i => [$label, $cents, $count])
        <div class="border-border p-4 sm:p-5 {{ $i % 2 === 0 ? 'border-r' : '' }} {{ $i < 2 ? 'border-b lg:border-b-0' : '' }} {{ $i === 1 ? 'lg:border-r' : '' }} {{ $i === 2 ? 'lg:border-r' : '' }}">
            <dt class="text-sm text-muted-foreground">{{ $label }}</dt>
            <dd class="money mt-1 text-2xl sm:text-3xl">{{ Money::format($cents) }}@if ($count !== null) <span class="text-sm font-medium text-muted-foreground">({{ $count }})</span>@endif</dd>
        </div>
    @endforeach
</dl>

<div class="mt-6 flex flex-wrap items-center justify-between gap-3">
    <nav aria-label="Filtrar cobranças" class="flex gap-1">
        @foreach (['todas' => 'Todas', 'abertas' => 'Abertas', 'pagas' => 'Pagas', 'vencidas' => 'Vencidas'] as $key => $label)
            <a href="{{ route('charges.index', array_filter(['filtro' => $key === 'todas' ? null : $key, 'q' => $q])) }}" @if ($filter === $key) aria-current="page" @endif
               class="rounded-md px-3 py-2 text-sm {{ $filter === $key ? 'bg-primary font-semibold text-primary-foreground' : 'text-muted-foreground hover:bg-muted' }}">{{ $label }}</a>
        @endforeach
    </nav>
    <form method="GET" action="{{ route('charges.index') }}" role="search" class="flex gap-2">
        @if ($filter !== 'todas')<input type="hidden" name="filtro" value="{{ $filter }}">@endif
        <label for="q" class="sr-only">Buscar por nome ou descrição</label>
        <input id="q" name="q" value="{{ $q }}" placeholder="Buscar por nome ou descrição" class="field w-64">
        <button class="btn btn-outline" aria-label="Buscar">@include('partials.icon', ['name' => 'search', 'class' => 'size-4'])</button>
    </form>
</div>

@if ($charges->isEmpty())
    <div class="mt-6 rounded-md border border-dashed border-input bg-card p-10 text-center">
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
            <li><a href="{{ route('charges.show', $c) }}" class="block rounded-md border border-border bg-card p-4">
                <span class="flex items-center justify-between"><span class="font-mono text-xs font-bold">{{ $c->code() }}</span><span class="badge badge-{{ ['aberta' => 'open', 'paga' => 'paid', 'expirada' => 'expired'][$s] }}">{{ $c->statusLabel() }}</span></span>
                <span class="money mt-1 block text-2xl">{{ $c->amount() }}</span>
                <span class="block text-sm">{{ $c->payer_name }} · {{ $c->description }}</span>
                <span class="block text-sm text-muted-foreground">Vence {{ $c->due_on->isToday() ? 'hoje' : $c->due_on->format('d/m/Y') }}</span>
            </a></li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $charges->links() }}</div>
@endif
@endsection
