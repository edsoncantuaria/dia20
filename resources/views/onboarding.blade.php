@extends('layouts.app')

@section('content')
<div class="card" style="max-width:640px;">
    <h1>Cadastrar seu MEI</h1>
    <p class="muted">Informe os dados básicos. O Dia 20 usa isso apenas para mostrar seus prazos.</p>
    <form method="POST" action="{{ route('onboarding.store') }}">
        @csrf
        <label for="name">Nome do negócio</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255">

        <label for="cnpj">CNPJ</label>
        <input id="cnpj" name="cnpj" type="text" value="{{ old('cnpj') }}" required placeholder="00.000.000/0000-00" maxlength="18">

        <label for="opened_at">Data de abertura</label>
        <input id="opened_at" name="opened_at" type="date" value="{{ old('opened_at') }}" required>

        <label for="activity">Atividade</label>
        <select id="activity" name="activity" required>
            <option value="">Selecione</option>
            <option value="comercio_industria" @selected(old('activity') === 'comercio_industria')>Comércio/indústria</option>
            <option value="servicos" @selected(old('activity') === 'servicos')>Serviços</option>
            <option value="ambos" @selected(old('activity') === 'ambos')>Ambos</option>
        </select>
        <p class="muted">A atividade é apenas informativa. O Dia 20 não calcula imposto.</p>

        <p style="margin-top:16px;">
            <button type="submit">Salvar e ver meus prazos</button>
        </p>
    </form>
</div>
@endsection
