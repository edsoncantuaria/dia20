@extends('layouts.app')

@section('content')
<div class="card" style="max-width:520px;">
    <h1>Esqueci minha senha</h1>
    <p class="muted">Informe seu e-mail para receber um link de redefinição.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email">

        <p style="margin-top:16px;">
            <button type="submit">Enviar link</button>
        </p>
    </form>
    <p><a href="{{ route('login') }}">Voltar para entrar</a></p>
</div>
@endsection
