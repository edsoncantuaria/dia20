@extends('layouts.app', ['title' => 'Cadastrar seu MEI'])

@section('content')
<div class="centro animar" style="max-width:560px;">
    <p class="eyebrow">Cadastro do MEI</p>
    <h1>Um passo. O ano inteiro aparece.</h1>
    <p class="sub">Informe os dados básicos do seu MEI para montar seus prazos de {{ now('America/Sao_Paulo')->format('Y') }}.</p>

    <form class="form-card" method="POST" action="{{ route('onboarding.store') }}" novalidate>
        @csrf
        <div class="campo">
            <label for="name">Nome do negócio <span aria-hidden="true">*</span></label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" placeholder="Ex.: Ateliê da Maria">
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="campo" x-data="cnpjLookup('{{ route('cnpj.show', ['cnpj' => '__CNPJ__']) }}')">
            <label for="cnpj">CNPJ <span aria-hidden="true">*</span></label>
            <div style="display:flex; gap:8px; align-items:stretch;">
                <input id="cnpj" name="cnpj" type="text" value="{{ old('cnpj') }}" required maxlength="18" inputmode="numeric" autocomplete="off" placeholder="00.000.000/0000-00"
                    x-ref="cnpj" x-model="value" @input="mask()" style="flex:1; min-width:0;">
                <button type="button" class="btn-mini" x-show="canLookup()" x-cloak @click="lookup()" :disabled="loading" :aria-busy="loading ? 'true' : 'false'">
                    <span x-show="!loading">Buscar CNPJ</span>
                    <span x-show="loading">Buscando...</span>
                </button>
            </div>
            <p class="field-hint">Somente números. A máscara é aplicada automaticamente.</p>
            <p class="field-hint" x-show="status" x-text="status" aria-live="polite" style="color:var(--ink); font-weight:500;"></p>
            @error('cnpj') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="campo">
            <label for="opened_at">Data de abertura <span aria-hidden="true">*</span></label>
            <input id="opened_at" name="opened_at" type="date" value="{{ old('opened_at') }}" required>
            <p class="field-hint">Usada para calcular a partir de qual competência o DAS aparece.</p>
            @error('opened_at') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="campo">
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

        <button type="submit" class="btn btn-block">Salvar e ver meus prazos</button>
    </form>
</div>
@endsection
