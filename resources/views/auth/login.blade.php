@extends('layouts.app', ['title' => 'Entrar'])

@section('content')
<div class="centro animar">
    <p class="eyebrow">Entrar na conta</p>
    <h1>De volta ao dia 20.</h1>
    <p class="sub">Seus prazos, pagamentos e faturamento esperam por você.</p>

    <form class="form-card" method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <div class="campo">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" inputmode="email" placeholder="voce@exemplo.com">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="campo">
            <label for="password">
                Senha
                <a href="{{ route('password.request') }}">esqueci a senha</a>
            </label>
            <input id="password" name="password" type="password" required autocomplete="current-password">
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <button class="btn btn-block" type="submit">Entrar</button>

        @if (! app()->isProduction())
            <div class="demo-box">
                <b>Demonstração</b> — use a conta de exemplo:<br>
                E-mail: <code>demo@dia20.example</code><br>
                Senha: <code>senha-demo-1234</code>
            </div>
        @endif

        <p class="troca">Ainda não tem conta? <a href="{{ route('register') }}">Criar conta grátis</a></p>
    </form>
</div>
@endsection
