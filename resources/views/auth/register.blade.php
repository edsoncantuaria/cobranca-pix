@extends('layouts.auth')
@section('title', 'Criar conta')
@section('band', 'Nova conta')
@section('aside-note', 'Quem recebe dá nome à ficha. O nome do recebedor aparece no QR de todas as cobranças.')
@section('content')
    <h1 class="text-3xl font-bold tracking-tight">Abrir sua conta</h1>
    <p class="mt-2 text-muted-foreground">Leva um minuto. Sem cartão, sem cobrança por usar.</p>
    <form method="POST" action="{{ route('register.store') }}" class="mt-8 space-y-5">@csrf
        <div>
            <label for="merchant_name" class="label">Nome de quem recebe</label>
            <input id="merchant_name" name="merchant_name" value="{{ old('merchant_name') }}" required maxlength="25" autocomplete="organization" class="field" aria-describedby="merchant-ajuda">
            <p id="merchant-ajuda" class="mt-1.5 text-sm text-muted-foreground">Seu nome ou o do negócio, até 25 letras.</p>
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
            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="field" aria-describedby="senha-ajuda">
            <p id="senha-ajuda" class="mt-1.5 text-sm text-muted-foreground">Mínimo de 8 caracteres, com letras e números.</p>
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="label">Repita a senha</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="field">
        </div>
        <button class="btn btn-primary w-full">Criar conta</button>
    </form>
    <p class="mt-8 text-center text-sm text-muted-foreground">Já tem conta? <a href="{{ route('login') }}" class="font-semibold text-foreground underline underline-offset-4">Entrar</a></p>
@endsection
