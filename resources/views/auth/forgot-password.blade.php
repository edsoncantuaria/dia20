@extends('layouts.app', ['title' => 'Recuperar senha'])

@section('content')
<div class="centro animar">
    <p class="eyebrow">Recuperação</p>
    <h1>Recupere o acesso.</h1>
    <p class="sub">Informe seu e-mail para receber o link de redefinição (válido por 60 minutos).</p>

    <form class="form-card" method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <div class="campo">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" inputmode="email" placeholder="voce@exemplo.com">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <button class="btn btn-block" type="submit">Enviar link</button>

        <p class="troca"><a href="{{ route('login') }}">Voltar para entrar</a></p>
    </form>
</div>
@endsection
