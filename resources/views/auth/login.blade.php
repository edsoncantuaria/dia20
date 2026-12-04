@extends('layouts.app')

@section('content')
<div class="auth-shell">
    <div class="auth-aside">
        <p class="auth-kicker">Acesso</p>
        <h1 class="auth-title">Entre para ver seus prazos.</h1>
        <p class="auth-lead">O calendário do seu MEI fica aqui: o dia 20 marcado, o que está pago e o que ainda vence.</p>
        <div style="margin-top:2rem;display:flex;gap:0.75rem;align-items:center;">
            <span class="stamp stamp-open">DAS-MEI</span>
            <span class="mono muted" style="font-size:0.8125rem;">vence todo dia 20</span>
        </div>
    </div>

    <div class="card auth-card">
        <h2 class="auth-card-title">Entrar</h2>
        <p class="auth-card-sub">Use o e-mail e a senha da sua conta.</p>

        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf
            <div class="field">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" inputmode="email" placeholder="voce@exemplo.com">
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="password">Senha</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
                @error('password') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div style="margin-top:1.5rem;display:flex;gap:0.75rem;align-items:center;flex-wrap:wrap;">
                <button type="submit" class="btn">Entrar</button>
                <a class="landing-link" href="{{ route('password.request') }}">Esqueci minha senha</a>
            </div>
        </form>

        <hr class="auth-sep">
        <p class="auth-links">
            <span>Ainda não tem conta? <a href="{{ route('register') }}">Criar conta</a></span>
        </p>
    </div>
</div>
@endsection
