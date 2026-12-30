@extends('layouts.app')

@section('content')
<div class="wrap" style="padding-top:2rem;padding-bottom:2rem;">
    <div class="error-page">
        <p class="error-code mono" aria-hidden="true">404</p>
        <p class="eyebrow">{{ __('Erro 404') }}</p>
        <h1 class="error-title">{{ __('Página não encontrada') }}</h1>
        <p class="error-text">{{ __('A página que você tentou abrir não existe ou mudou de lugar.') }}</p>
        <div class="error-actions">
            <a class="btn" href="{{ url('/') }}">{{ __('Ir para o início') }}</a>
        </div>
    </div>
</div>
@endsection
