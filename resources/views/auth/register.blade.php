@extends('layouts.app', ['title' => __('Criar conta')])

@section('content')
<div class="centro animar">
    <p class="eyebrow">{{ __('Criar conta') }}</p>
    <h1>{{ __('Comece pelo seu MEI.') }}</h1>
    <p class="sub">{{ __('Leva menos de um minuto. Depois você informa o CNPJ e vê seus prazos.') }}</p>

    <form class="form-card" method="POST" action="{{ route('register') }}" novalidate>
        @csrf
        <div class="campo">
            <label for="name">{{ __('Nome') }}</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="{{ __('Seu nome') }}">
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="campo">
            <label for="email">{{ __('E-mail') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" inputmode="email" placeholder="{{ __('voce@exemplo.com') }}">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="campo">
            <label for="password">{{ __('Senha') }}</label>
            <input id="password" name="password" type="password" required autocomplete="new-password">
            <p class="field-hint">{{ __('Mínimo de 10 caracteres.') }}</p>
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="campo">
            <label for="password_confirmation">{{ __('Confirmar senha') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            @error('password_confirmation') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <button class="btn btn-block" type="submit">{{ __('Criar conta') }}</button>

        <p class="troca">{{ __('Já tem conta?') }} <a href="{{ route('login') }}">{{ __('Entrar') }}</a></p>
    </form>
</div>
@endsection
