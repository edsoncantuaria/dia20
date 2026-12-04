@extends('layouts.app')

@section('content')
<div class="auth-shell">
    <div class="auth-aside">
        <p class="auth-kicker">Nova senha</p>
        <h1 class="auth-title">Defina uma senha nova.</h1>
        <p class="auth-lead">Escolha uma senha com pelo menos 10 caracteres. Depois disso, você entra normalmente.</p>
    </div>

    <div class="card auth-card">
        <h2 class="auth-card-title">Redefinir senha</h2>
        <p class="auth-card-sub">Confirme seu e-mail e escolha a nova senha.</p>

        <form method="POST" action="{{ route('password.store') }}" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="field">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email" inputmode="email">
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="password">Nova senha</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" autofocus>
                <p class="field-hint">Mínimo de 10 caracteres.</p>
                @error('password') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Confirmar nova senha</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
                @error('password_confirmation') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div style="margin-top:1.5rem;">
                <button type="submit" class="btn">Redefinir senha</button>
            </div>
        </form>
    </div>
</div>
@endsection
