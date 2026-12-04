@extends('layouts.app')

@section('content')
<div class="card" style="max-width:640px;">
    <p class="muted">Erro 403</p>
    <h1>Acesso não autorizado</h1>
    <p>Você não tem permissão para acessar esta página.</p>
    <p><a class="btn btn-secondary" href="{{ url('/') }}">Ir para o início</a></p>
</div>
@endsection
