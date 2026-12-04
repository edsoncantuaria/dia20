@extends('layouts.app')

@section('content')
<div class="card" style="max-width:520px;">
    <h1>Criar conta</h1>
    <p class="muted">Crie sua conta para acompanhar os prazos do seu MEI.</p>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <label for="name">Nome</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name">

        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">

        <label for="password">Senha</label>
        <input id="password" name="password" type="password" required autocomplete="new-password">
        <p class="muted">Mínimo de 10 caracteres.</p>

        <label for="password_confirmation">Confirmar senha</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">

        <p style="margin-top:16px;">
            <button type="submit">Criar conta</button>
        </p>
    </form>
    <p><a href="{{ route('login') }}">Já tenho conta</a></p>
</div>
@endsection
