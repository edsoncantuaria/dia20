@extends('layouts.app')

@section('content')
<h1>Lembretes</h1>
<p class="muted">{{ $business->name }} — CNPJ {{ $business->maskedCnpj() }}</p>

<div class="card" style="max-width:640px;">
    <p>Escolha quando receber lembrete por e-mail sobre obrigações próximas.</p>
    <form method="POST" action="{{ route('preferences.update', ['business' => $business]) }}">
        @csrf
        @method('PUT')

        <label>
            <input type="checkbox" name="remind_7d" value="1" @checked(old('remind_7d', $preferences->remind_7d)) style="width:auto;">
            7 dias antes
        </label>
        <label>
            <input type="checkbox" name="remind_3d" value="1" @checked(old('remind_3d', $preferences->remind_3d)) style="width:auto;">
            3 dias antes
        </label>
        <label>
            <input type="checkbox" name="remind_on_day" value="1" @checked(old('remind_on_day', $preferences->remind_on_day)) style="width:auto;">
            No dia do vencimento
        </label>

        <p style="margin-top:16px;">
            <button type="submit">Salvar preferências</button>
        </p>
    </form>
</div>
@endsection
