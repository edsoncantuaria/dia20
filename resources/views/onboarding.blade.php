@extends('layouts.app')

@section('content')
<div class="auth-shell">
    <div class="auth-aside">
        <p class="auth-kicker">Cadastro do MEI</p>
        <h1 class="auth-title">Um passo. O ano inteiro aparece.</h1>
        <p class="auth-lead">Informe os dados básicos do seu MEI. O Dia 20 monta o calendário de {{ now('America/Sao_Paulo')->format('Y') }} com os prazos que cabem para você.</p>
        <div style="margin-top:2rem;border-top:1px solid var(--color-hairline);padding-top:1rem;max-width:380px;">
            <p style="font-size:0.875rem;color:var(--color-ink-muted);line-height:1.625rem;">O Dia 20 usa esses dados só para mostrar seus prazos. Não faz cálculo de imposto e não envia nada ao governo.</p>
        </div>
    </div>

    <div class="card auth-card">
        <h2 class="auth-card-title">Cadastrar seu MEI</h2>
        <p class="auth-card-sub">Os campos com * são obrigatórios.</p>

        <form method="POST" action="{{ route('onboarding.store') }}" novalidate>
            @csrf
            <div class="field">
                <label for="name">Nome do negócio <span aria-hidden="true">*</span></label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" placeholder="Ex.: Ateliê Aurora">
                @error('name') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field" x-data="cnpjLookup('{{ route('cnpj.show', ['cnpj' => '__CNPJ__']) }}')">
                <label for="cnpj">CNPJ <span aria-hidden="true">*</span></label>
                <div style="display:flex;gap:0.5rem;align-items:flex-start;">
                    <input id="cnpj" name="cnpj" type="text" value="{{ old('cnpj') }}" required maxlength="18" inputmode="numeric" autocomplete="off" placeholder="00.000.000/0000-00"
                        x-ref="cnpj" x-model="value" x-on:input="mask()" style="flex:1;min-width:0;">
                    <button type="button" class="btn btn-secondary btn-sm" x-show="canLookup()" x-cloak x-on:click="lookup()" :disabled="loading" :aria-busy="loading ? 'true' : 'false'" style="white-space:nowrap;min-height:44px;">
                        <span x-show="!loading">Buscar CNPJ</span>
                        <span x-show="loading">Buscando...</span>
                    </button>
                </div>
                <p class="field-hint">Somente números. A máscara é aplicada automaticamente.</p>
                <p class="field-hint" x-show="status" x-text="status" aria-live="polite" style="margin-top:0.5rem;"></p>
                @error('cnpj') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="opened_at">Data de abertura <span aria-hidden="true">*</span></label>
                <input id="opened_at" name="opened_at" type="date" value="{{ old('opened_at') }}" required>
                <p class="field-hint">Usada para calcular a partir de qual competência o DAS aparece.</p>
                @error('opened_at') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="activity">Atividade <span aria-hidden="true">*</span></label>
                <select id="activity" name="activity" required>
                    <option value="">Selecione</option>
                    <option value="comercio_industria" @selected(old('activity') === 'comercio_industria')>Comércio ou indústria</option>
                    <option value="servicos" @selected(old('activity') === 'servicos')>Serviços</option>
                    <option value="ambos" @selected(old('activity') === 'ambos')>Comércio/indústria e serviços</option>
                </select>
                <p class="field-hint">Informação só de referência. O Dia 20 não calcula imposto.</p>
                @error('activity') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div style="margin-top:1.5rem;">
                <button type="submit" class="btn">Salvar e ver meus prazos</button>
            </div>
        </form>
    </div>
</div>
@endsection
