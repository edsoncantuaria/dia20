@extends('layouts.app')

@section('content')
<div class="card" style="max-width:640px;">
    <p class="muted">Erro 419</p>
    <h1>Sessão expirada</h1>
    <p>Sua sessão expirou. Atualize a página e tente novamente.</p>
    <p><a class="btn btn-secondary" href="{{ url('/') }}">Ir para o início</a></p>
</div>
@endsection
