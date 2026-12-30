@extends('layouts.app', ['title' => __('Redefinir senha')])

@section('content')
<div class="centro animar">
    <p class="eyebrow">{{ __('Nova senha') }}</p>
    <h1>{{ __('Redefinir senha') }}</h1>
    <p class="sub">{{ __('Escolha uma nova senha com pelo menos 10 caracteres.') }}</p>

    <form class="form-card" method="POST" action="{{ route('password.store') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="campo">
            <label for="email">{{ __('E-mail') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email" inputmode="email">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="campo">
            <label for="password">{{ __('Nova senha') }}</label>
            <input id="password" name="password" type="password" required autocomplete="new-password" autofocus>
            <p class="field-hint">{{ __('Mínimo de 10 caracteres.') }}</p>
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="campo">
            <label for="password_confirmation">{{ __('Confirmar nova senha') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            @error('password_confirmation') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <button class="btn btn-block" type="submit">{{ __('Redefinir senha') }}</button>
    </form>
</div>
@endsection
