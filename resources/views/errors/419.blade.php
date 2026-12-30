@extends('layouts.app')

@section('content')
<div class="wrap" style="padding-top:2rem;padding-bottom:2rem;">
    <div class="error-page">
        <p class="error-code mono" aria-hidden="true">419</p>
        <p class="eyebrow">{{ __('Erro 419') }}</p>
        <h1 class="error-title">{{ __('Sessão expirada') }}</h1>
        <p class="error-text">{{ __('Sua sessão expirou por segurança. Atualize a página e tente novamente.') }}</p>
        <div class="error-actions">
            <a class="btn" href="{{ url()->previous() }}">{{ __('Voltar e tentar de novo') }}</a>
            <a class="btn btn-secondary" href="{{ url('/') }}">{{ __('Ir para o início') }}</a>
        </div>
    </div>
</div>
@endsection
