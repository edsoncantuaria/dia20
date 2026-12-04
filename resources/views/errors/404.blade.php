@extends('layouts.app')

@section('content')
<div class="container-page" style="padding-top:2rem;padding-bottom:2rem;">
    <div class="error-page">
        <p class="error-code mono" aria-hidden="true">404</p>
        <p class="page-kicker">Erro 404</p>
        <h1 class="error-title">Página não encontrada</h1>
        <p class="error-text">A página que você tentou abrir não existe ou mudou de lugar.</p>
        <div class="error-actions">
            <a class="btn" href="{{ url('/') }}">Ir para o início</a>
        </div>
    </div>
</div>
@endsection
