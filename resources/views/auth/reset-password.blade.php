@extends('layouts.app', ['title' => 'Redefinir senha'])

@section('content')
<div class="centro animar">
    <p class="eyebrow">Nova senha</p>
    <h1>Redefinir senha</h1>
    <p class="sub">Escolha uma nova senha com pelo menos 10 caracteres.</p>

    <form class="form-card" method="POST" action="{{ route('password.store') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="campo">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email" inputmode="email">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="campo">
            <label for="password">Nova senha</label>
            <input id="password" name="password" type="password" required autocomplete="new-password" autofocus>
            <p class="field-hint">Mínimo de 10 caracteres.</p>
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="campo">
            <label for="password_confirmation">Confirmar nova senha</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            @error('password_confirmation') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <button class="btn btn-block" type="submit">Redefinir senha</button>
    </form>
</div>
@endsection
