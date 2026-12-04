@extends('layouts.app')

@section('content')
<div class="card" style="max-width:640px;">
    <p class="muted">Erro 503</p>
    <h1>Serviço indisponível</h1>
    <p>O Dia 20 está temporariamente indisponível. Tente novamente em instantes.</p>
    <p><a class="btn btn-secondary" href="{{ url('/') }}">Ir para o início</a></p>
</div>
@endsection
