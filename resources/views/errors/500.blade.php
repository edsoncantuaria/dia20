@extends('layouts.app')

@section('content')
<div class="container-page" style="padding-top:2rem;padding-bottom:2rem;">
    <div class="error-page">
        <p class="error-code mono" aria-hidden="true">500</p>
        <p class="page-kicker">Erro 500</p>
        <h1 class="error-title">Algo deu errado</h1>
        <p class="error-text">Ocorreu um erro interno. Tente novamente em alguns instantes.</p>
        <div class="error-actions">
            <a class="btn" href="{{ url('/') }}">Ir para o início</a>
        </div>
    </div>
</div>
@endsection
