@extends('layouts.app')

@section('content')
<div class="card" style="max-width:640px;">
    <p class="muted">Erro 429</p>
    <h1>Muitas tentativas</h1>
    <p>Você fez muitas tentativas em pouco tempo. Aguarde um momento e tente de novo.</p>
    <p><a class="btn btn-secondary" href="{{ url('/') }}">Ir para o início</a></p>
</div>
@endsection
