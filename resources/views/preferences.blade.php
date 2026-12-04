@extends('layouts.app')

@section('content')
<div class="page-header">
    <div>
        <p class="page-kicker">Lembretes</p>
        <h1 class="page-title">Quando avisar</h1>
        <p class="page-subtitle">{{ $business->name }} <span class="muted">·</span> <span class="mono" style="font-size:0.875em;">{{ $business->maskedCnpj() }}</span></p>
    </div>
</div>

<div class="card card-pad" style="max-width:720px;">
    <h2 class="section-title" style="margin-bottom:0.25rem;">Preferências de e-mail</h2>
    <p class="section-sub" style="margin-bottom:1.25rem;">Escolha quando receber lembrete sobre obrigações próximas. Os e-mails são enviados pelo Dia 20 conforme sua configuração.</p>

    <form method="POST" action="{{ route('preferences.update', ['business' => $business]) }}">
        @csrf
        @method('PUT')

        <fieldset style="border:0;padding:0;margin:0;min-width:0;">
            <legend class="sr-only">Quando receber lembretes</legend>
            <div class="check-list">
                <label class="check-row">
                    <input type="checkbox" name="remind_7d" value="1" @checked(old('remind_7d', $preferences->remind_7d))>
                    <span class="check-row-body">
                        <span class="check-row-title">7 dias antes</span>
                        <span class="check-row-desc">Uma semana antes do vencimento.</span>
                    </span>
                </label>
                <label class="check-row">
                    <input type="checkbox" name="remind_3d" value="1" @checked(old('remind_3d', $preferences->remind_3d))>
                    <span class="check-row-body">
                        <span class="check-row-title">3 dias antes</span>
                        <span class="check-row-desc">Poucos dias antes, para dar tempo de pagar.</span>
                    </span>
                </label>
                <label class="check-row">
                    <input type="checkbox" name="remind_on_day" value="1" @checked(old('remind_on_day', $preferences->remind_on_day))>
                    <span class="check-row-body">
                        <span class="check-row-title">No dia do vencimento</span>
                        <span class="check-row-desc">No próprio dia 20 (ou na data nominal da obrigação).</span>
                    </span>
                </label>
            </div>
        </fieldset>

        <div style="margin-top:1.5rem;">
            <button type="submit" class="btn">Salvar preferências</button>
        </div>
    </form>
</div>
@endsection
