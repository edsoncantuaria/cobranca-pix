@extends('layouts.auth')
@section('title', 'Nova senha')
@section('band', 'Quitado')
@section('aside-note', 'Escolha uma senha nova. O link usado deixa de funcionar.')
@section('content')
    <h1 class="text-3xl font-bold tracking-tight">Criar nova senha</h1>
    <p class="mt-2 text-muted-foreground">Mínimo de 8 caracteres, com letras e números.</p>
    <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5">@csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="email" class="label">E-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username" class="field">
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="label">Nova senha</label>
            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" autofocus class="field">
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="label">Repita a nova senha</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="field">
        </div>
        <button class="btn btn-primary w-full">Salvar nova senha</button>
    </form>
@endsection
