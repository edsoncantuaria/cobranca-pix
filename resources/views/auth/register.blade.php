@extends('layouts.auth')
@section('title', 'Criar conta')
@section('band', 'Nova conta')
@section('band_code', 'QUITA · 001')
@section('aside-note', 'Quem recebe dá nome à ficha. O nome do recebedor aparece no QR de todas as cobranças.')
@section('ficha')
    <div class="px-5 pb-5 pt-5">
        <p class="text-sm text-muted-foreground">Nome de quem recebe</p>
        <p class="text-3xl font-bold tracking-tight">Marina Design</p>
    </div>
    <div class="picote"></div>
    <div class="p-5">
        <p class="font-mono text-[11px] uppercase tracking-wider text-muted-foreground">Primeiros passos</p>
        <ol class="mt-3 space-y-3">
            @foreach (['Crie a conta', 'Gere a primeira ficha', 'Receba e confira'] as $i => $step)
                <li class="flex items-center gap-3"><span class="grid size-6 place-items-center rounded-full border border-foreground text-xs font-bold">{{ $i + 1 }}</span>{{ $step }}</li>
            @endforeach
        </ol>
    </div>
@endsection
@section('content')
    <h1 class="text-3xl font-bold tracking-tight">Abrir sua conta</h1>
    <p class="mt-2 text-muted-foreground">Leva um minuto. Sem cartão, sem cobrança por usar.</p>
    <form method="POST" action="{{ route('register.store') }}" class="mt-8 space-y-5" x-data="{ pw: '', show: false, get rules() { return { len: this.pw.length >= 8, letter: /[A-Za-z]/.test(this.pw), num: /\d/.test(this.pw) }; }, get score() { return Object.values(this.rules).filter(Boolean).length + (this.pw.length >= 12 ? 1 : 0); } }">@csrf
        <div>
            <label for="merchant_name" class="label">Nome de quem recebe</label>
            <input id="merchant_name" name="merchant_name" value="{{ old('merchant_name') }}" required maxlength="25" autocomplete="organization" class="field" aria-describedby="merchant-ajuda">
            <p id="merchant-ajuda" class="mt-1.5 text-sm text-muted-foreground">Aparece no QR, até 25 letras.</p>
            @error('merchant_name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="name" class="label">Seu nome</label>
            <input id="name" name="name" value="{{ old('name') }}" required autocomplete="name" class="field">
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="email" class="label">E-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" class="field">
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="label">Senha</label>
            <div class="relative">
                <input id="password" name="password" :type="show ? 'text' : 'password'" x-model="pw" required minlength="8" autocomplete="new-password" class="field pr-20" aria-describedby="senha-regras">
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-1 my-1 rounded-md px-3 text-sm font-semibold hover:bg-muted" :aria-pressed="show" x-text="show ? 'Ocultar' : 'Mostrar'">Mostrar</button>
            </div>
            <div class="mt-2 grid grid-cols-4 gap-1" aria-hidden="true">
                <template x-for="i in 4"><span class="h-1 rounded-full" :class="score >= i ? (score >= 4 ? 'bg-success' : 'bg-foreground') : 'bg-input'"></span></template>
            </div>
            <ul id="senha-regras" class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
                <li :class="rules.len && 'font-semibold text-success'" x-text="(rules.len ? '✓ ' : '• ') + 'mínimo 8 caracteres'"></li>
                <li :class="rules.letter && 'font-semibold text-success'" x-text="(rules.letter ? '✓ ' : '• ') + 'letra'"></li>
                <li :class="rules.num && 'font-semibold text-success'" x-text="(rules.num ? '✓ ' : '• ') + 'número'"></li>
            </ul>
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="label">Repita a senha</label>
            <input id="password_confirmation" name="password_confirmation" :type="show ? 'text' : 'password'" required autocomplete="new-password" class="field">
        </div>
        <div>
            <label class="flex items-start gap-2.5 text-sm"><input type="checkbox" name="ack" value="1" required class="mt-0.5 size-4 accent-primary" @checked(old('ack'))> Entendo que é uma demonstração sem dinheiro real.</label>
            @error('ack')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-primary w-full">Criar conta</button>
    </form>
    <p class="mt-8 text-center text-sm text-muted-foreground">Já tem conta? <a href="{{ route('login') }}" class="font-semibold text-foreground underline underline-offset-4">Entrar</a></p>
@endsection
