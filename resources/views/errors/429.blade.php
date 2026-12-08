@extends('layouts.app')

@section('content')
<div class="wrap" style="padding-top:2rem;padding-bottom:2rem;">
    <div class="error-page">
        <p class="error-code mono" aria-hidden="true">429</p>
        <p class="eyebrow">Erro 429</p>
        <h1 class="error-title">Muitas tentativas</h1>
        <p class="error-text">Você fez muitas tentativas em pouco tempo. Aguarde um momento e tente de novo.</p>
        <div class="error-actions">
            <a class="btn btn-secondary" href="{{ url('/') }}">Ir para o início</a>
        </div>
    </div>
</div>
@endsection
