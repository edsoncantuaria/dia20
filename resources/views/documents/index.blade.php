@extends('layouts.app', ['title' => __('Documentos')])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;

    $todayFormatted = MeiReference::formatDayMonth($now);
    $openedFormatted = MeiReference::formatLongDate($openedAt);
@endphp

<div class="wrap" x-data="cnpjLookup('{{ route('cnpj.show', ['cnpj' => '__CNPJ__']) }}', '{{ $business->cnpj }}')">
    <section class="pagina animar">
        <p class="eyebrow">{{ __('Documentos') }} · {{ $business->name }}</p>
        <h1>{{ __('Os papéis do MEI, num só lugar.') }}</h1>
        <p class="lead">{{ __('Certificado, cartão CNPJ e a situação cadastral — os três documentos que banco, fornecedor e cliente pedem.') }}</p>
    </section>

    <div class="grade-docs animar d1">
        <div class="doc">
            <div class="ico">{{ __('CCMEI') }}</div>
            <h2>{{ __('Certificado MEI') }}</h2>
            <p>{{ __('O documento que comprova o MEI — o mais pedido por bancos e clientes.') }}</p>
            <p class="estado ok">{{ __('Abertura em :date', ['date' => $openedFormatted]) }}</p>
            <a class="btn-mini" href="{{ MeiReference::CCMEI_URL }}" target="_blank" rel="noopener">{{ __('Emitir no portal oficial ↗') }}</a>
        </div>

        <div class="doc">
            <div class="ico">{{ __('CNPJ') }}</div>
            <h2>{{ __('Cartão CNPJ') }}</h2>
            <p>{{ __('Inscrição e situação cadastral na Receita Federal.') }}</p>
            <p class="estado ok">CNPJ {{ $business->maskedCnpj() }}</p>
            <a class="btn-mini" href="{{ MeiReference::CNPJ_CARD_URL }}" target="_blank" rel="noopener">{{ __('Abrir cartão na Receita ↗') }}</a>
            <a class="btn-mini" href="{{ route('cnpj.consultation', $business) }}">{{ __('Consultar outro CNPJ') }}</a>
        </div>

        <div class="doc">
            <div class="ico">{{ __('DAS') }}</div>
            <h2>{{ __('Consulta de situação') }}</h2>
            <p>{{ __('CNPJ ativo? Alguma pendência de DAS ou da DASN?') }}</p>
            <p class="estado ok" x-show="!status">
                {{ __('Hoje, :date', ['date' => $todayFormatted]) }} · {{ $overdueCount === 0 ? __('sem pendências registradas') : $overdueCount.' '.($overdueCount === 1 ? __('pendência atrasada') : __('pendências atrasadas')) }}
            </p>
            <p class="estado ok" x-show="status" x-cloak x-text="status" aria-live="polite"></p>
            <button class="btn-mini" type="button" @click="lookup()" :disabled="loading" :aria-busy="loading ? 'true' : 'false'">
                <span x-show="!loading">{{ __('Consultar de novo') }}</span>
                <span x-show="loading" x-cloak>{{ __('Consultando...') }}</span>
            </button>
        </div>
    </div>

    <section class="secao">
        <div class="card">
            <div class="linha" style="border-top:none;">
                <div>
                    <div class="o-que">{{ $business->name }}</div>
                    <div class="detalhe">{{ MeiReference::activityLabel($business->activity) }}</div>
                </div>
                <div class="lado">
                    <div class="data mono">{{ $business->maskedCnpj() }}</div>
                </div>
            </div>
            <div class="linha">
                <div>
                    <div class="o-que">{{ __('Abertura do MEI') }}</div>
                    <div class="detalhe">{{ $openedFormatted }}</div>
                </div>
                <div class="lado">
                    <div class="data">{{ $ageLabel }}</div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
