@extends('layouts.app')

@section('content')
<div class="container-page" style="padding-top:2rem;padding-bottom:2rem;">
    <div class="error-page">
        <p class="error-code mono" aria-hidden="true">503</p>
        <p class="page-kicker">Erro 503</p>
        <h1 class="error-title">Em manutenção</h1>
        <p class="error-text">O Dia 20 está indisponível por um momento. Volte em breve.</p>
        <div class="error-actions">
            <a class="btn btn-secondary" href="{{ url('/') }}">Tentar início</a>
        </div>
    </div>
</div>
@endsection
