@extends('layouts.app')

@section('content')
<div class="card" style="max-width:640px;">
    <p class="muted">Erro 404</p>
    <h1>Página não encontrada</h1>
    <p>A página que você tentou abrir não existe.</p>
    <p><a class="btn btn-secondary" href="{{ url('/') }}">Ir para o início</a></p>
</div>
@endsection
