@extends('layouts.app')

@section('content')
<div class="auth-shell">
    <div class="auth-aside">
        <p class="auth-kicker">Recuperação</p>
        <h1 class="auth-title">Recupere o acesso.</h1>
        <p class="auth-lead">Informe o e-mail da sua conta. Se ele estiver cadastrado, você recebe um link para criar uma nova senha.</p>
    </div>

    <div class="card auth-card">
        <h2 class="auth-card-title">Esqueci minha senha</h2>
        <p class="auth-card-sub">O link de redefinição vale por 60 minutos.</p>

        <form method="POST" action="{{ route('password.email') }}" novalidate>
            @csrf
            <div class="field">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" inputmode="email" placeholder="voce@exemplo.com">
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div style="margin-top:1.5rem;display:flex;gap:0.75rem;align-items:center;flex-wrap:wrap;">
                <button type="submit" class="btn">Enviar link</button>
                <a class="landing-link" href="{{ route('login') }}">Voltar para entrar</a>
            </div>
        </form>
    </div>
</div>
@endsection
