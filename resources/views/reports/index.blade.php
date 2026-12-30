@extends('layouts.app', ['title' => __('Relatórios')])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;

    $monthLower = MeiReference::monthInline($month);
@endphp

<div class="wrap">
    <section class="pagina animar">
        <p class="eyebrow">{{ __('Relatórios · prontos para enviar') }}</p>
        <h1>{{ __('Os números, prontos pro contador.') }}</h1>
        <p class="lead">
            {{ __('O que o contador e o banco pedem, em PDF.') }}
            <x-info-popover :label="__('O que tem nos relatórios')">
                {{ __('Receita do mês, receita por categoria e o resumo da DASN — tudo somado do que você já registrou no Dia 20.') }}
            </x-info-popover>
        </p>
    </section>

    <div class="grade-docs animar d1">
        <div class="doc">
            <div class="ico">{{ __('PDF') }}</div>
            <h2>{{ __('Relatório mensal') }}</h2>
            <p>
                {{ __('Receita bruta mês a mês e a posição no teto.') }}
                <x-info-popover :label="__('Sobre o relatório mensal')">
                    {{ __('É o relatório obrigatório até o dia 20 de cada mês.') }}
                </x-info-popover>
            </p>
            <p class="estado ok">{{ __(':month de :year', ['month' => $monthName, 'year' => $year]) }} · {{ __(':value no mês', ['value' => MeiReference::formatBrl($monthRevenue)]) }}</p>
            <a class="btn-mini" href="{{ route('reports.monthly.pdf', ['business' => $business, 'year' => $year, 'month' => $month]) }}">{{ __('Baixar o PDF de :month', ['month' => $monthLower]) }}</a>
        </div>

        <div class="doc">
            <div class="ico">{{ __('PDF') }}</div>
            <h2>{{ __('Receita por categoria') }}</h2>
            <p>{{ __('Vendas e serviços separados, como a DASN pede.') }}</p>
            <p class="estado ok">{{ $year }} · {{ MeiReference::formatBrl($yearRevenue) }}</p>
            <a class="btn-mini" href="{{ route('reports.category.pdf', ['business' => $business, 'year' => $year]) }}">{{ __('Baixar o PDF') }}</a>
        </div>

        <div class="doc">
            <div class="ico">{{ __('PDF') }}</div>
            <h2>{{ __('Resumo para a DASN') }}</h2>
            <p>{{ __('O que a declaração anual pede, já somado.') }}</p>
            <p class="estado ok">{{ __('Ano-calendário :year', ['year' => $calendarYear]) }} · {{ MeiReference::formatBrl($dasnRevenue) }}</p>
            <a class="btn-mini" href="{{ route('reports.dasn.pdf', ['business' => $business, 'year' => $year]) }}">{{ __('Baixar o PDF') }}</a>
        </div>
    </div>

    <section class="secao">
        <div class="card">
            <div class="linha" style="border-top:none;">
                <div>
                    <div class="o-que">{{ __('Exportar os prazos do ano') }}</div>
                    <div class="detalhe">{{ __('Os 12 vencimentos com o dia útil e a situação, para a agenda ou a planilha.') }}</div>
                </div>
                <div class="lado" style="display:flex; gap:8px; flex-wrap:wrap;">
                    <a class="btn-mini" href="{{ route('export.ics', ['business' => $business, 'year' => $year]) }}">{{ __('Exportar .ics') }}</a>
                    <a class="btn-mini" href="{{ route('export.csv', ['business' => $business, 'year' => $year]) }}">{{ __('Exportar CSV') }}</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
