@extends('layouts.app')

@section('content')
<div class="wrap" style="padding-top:2rem;padding-bottom:2rem;">
    <div class="error-page">
        <p class="error-code mono" aria-hidden="true">403</p>
        <p class="eyebrow">{{ __('Erro 403') }}</p>
        <h1 class="error-title">{{ __('Acesso não permitido') }}</h1>
        <p class="error-text">{{ __('Você não tem permissão para ver esta página.') }}</p>
        <div class="error-actions">
            <a class="btn" href="{{ url('/') }}">{{ __('Ir para o início') }}</a>
        </div>
    </div>
</div>
@endsection
