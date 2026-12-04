@extends('layouts.app')

@section('content')
<div class="container-page" style="padding-top:2rem;padding-bottom:2rem;">
    <div class="error-page">
        <p class="error-code mono" aria-hidden="true">419</p>
        <p class="page-kicker">Erro 419</p>
        <h1 class="error-title">Sessão expirada</h1>
        <p class="error-text">Sua sessão expirou por segurança. Atualize a página e tente novamente.</p>
        <div class="error-actions">
            <a class="btn" href="{{ url()->previous() }}">Voltar e tentar de novo</a>
            <a class="btn btn-secondary" href="{{ url('/') }}">Ir para o início</a>
        </div>
    </div>
</div>
@endsection
