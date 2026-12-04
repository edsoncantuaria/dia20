@extends('layouts.app')

@section('content')
<div class="card" style="max-width:520px;">
    <h1>Redefinir senha</h1>
    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email">

        <label for="password">Nova senha</label>
        <input id="password" name="password" type="password" required autocomplete="new-password">
        <p class="muted">Mínimo de 10 caracteres.</p>

        <label for="password_confirmation">Confirmar nova senha</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">

        <p style="margin-top:16px;">
            <button type="submit">Redefinir senha</button>
        </p>
    </form>
</div>
@endsection
