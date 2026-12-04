@extends('layouts.app')

@section('content')
<div class="card" style="max-width:520px;">
    <h1>Entrar</h1>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email">

        <label for="password">Senha</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">

        <p style="margin-top:16px;">
            <button type="submit">Entrar</button>
        </p>
    </form>
    <p><a href="{{ route('password.request') }}">Esqueci minha senha</a></p>
    <p><a href="{{ route('register') }}">Criar conta</a></p>
</div>
@endsection
