@extends('layouts.app')

@section('content')
<div class="card" style="max-width:640px;">
    <p class="muted">Erro 500</p>
    <h1>Erro interno</h1>
    <p>Ocorreu um erro inesperado. Tente novamente em instantes.</p>
    <p><a class="btn btn-secondary" href="{{ url('/') }}">Ir para o início</a></p>
</div>
@endsection
