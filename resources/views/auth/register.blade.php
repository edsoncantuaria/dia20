@extends('layouts.app')

@section('content')
<div class="auth-shell">
    <div class="auth-aside">
        <p class="auth-kicker">Criar conta</p>
        <h1 class="auth-title">Comece pelo seu MEI.</h1>
        <p class="auth-lead">Crie a conta e, no próximo passo, cadastre o CNPJ. Em um minuto você vê o calendário do ano com os prazos do seu MEI.</p>
        <div style="margin-top:2rem;border-top:1px solid var(--color-hairline);padding-top:1rem;max-width:360px;">
            <p class="mono muted" style="font-size:0.6875rem;letter-spacing:0.08em;text-transform:uppercase;margin-bottom:0.5rem;">O que você vai informar</p>
            <p style="font-size:0.875rem;color:var(--color-ink-muted);line-height:1.625rem;">Nome, e-mail e senha. Depois: CNPJ, nome do negócio e data de abertura.</p>
        </div>
    </div>

    <div class="card auth-card">
        <h2 class="auth-card-title">Criar conta</h2>
        <p class="auth-card-sub">Leva menos de um minuto.</p>

        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf
            <div class="field">
                <label for="name">Nome</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="Seu nome">
                @error('name') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" inputmode="email" placeholder="voce@exemplo.com">
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="password">Senha</label>
                <input id="password" name="password" type="password" required autocomplete="new-password">
                <p class="field-hint">Mínimo de 10 caracteres.</p>
                @error('password') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Confirmar senha</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
                @error('password_confirmation') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div style="margin-top:1.5rem;">
                <button type="submit" class="btn">Criar conta</button>
            </div>
        </form>

        <hr class="auth-sep">
        <p class="auth-links">
            <span>Já tem conta? <a href="{{ route('login') }}">Entrar</a></span>
        </p>
    </div>
</div>
@endsection
