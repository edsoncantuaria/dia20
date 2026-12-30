@extends('layouts.app', ['title' => __('Entrar')])

@section('content')
<div class="centro animar">
    <p class="eyebrow">{{ __('Entrar na conta') }}</p>
    <h1>{{ __('De volta ao dia 20.') }}</h1>
    <p class="sub">{{ __('Seus prazos, pagamentos e faturamento esperam por você.') }}</p>

    <form class="form-card" method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <div class="campo">
            <label for="email">{{ __('E-mail') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" inputmode="email" placeholder="{{ __('voce@exemplo.com') }}">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="campo">
            <label for="password">
                {{ __('Senha') }}
                <a href="{{ route('password.request') }}">{{ __('Recuperar senha') }}</a>
            </label>
            <input id="password" name="password" type="password" required autocomplete="current-password">
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <button class="btn btn-block" type="submit">{{ __('Entrar') }}</button>
        <p class="troca">{{ __('Ainda não tem conta?') }} <a href="{{ route('register') }}">{{ __('Criar conta grátis') }}</a></p>
    </form>
</div>
@endsection
