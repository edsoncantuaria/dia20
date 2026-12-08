@extends('layouts.app', ['title' => 'Relatórios'])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;

    $monthLower = strtolower($monthName);
@endphp

<div class="wrap">
    <section class="pagina animar">
        <p class="eyebrow">Relatórios · prontos para enviar</p>
        <h1>Os números, prontos pro contador.</h1>
        <p class="lead">
            O que o contador e o banco pedem, em PDF.
            <x-info-popover label="O que tem nos relatórios">
                Receita do mês, receita por categoria e o resumo da DASN — tudo somado do que você já registrou no Dia 20.
            </x-info-popover>
        </p>
    </section>

    <div class="grade-docs animar d1">
        <div class="doc">
            <div class="ico">PDF</div>
            <h2>Relatório mensal</h2>
            <p>
                Receita bruta mês a mês e a posição no teto.
                <x-info-popover label="Sobre o relatório mensal">
                    É o relatório obrigatório até o dia 20 de cada mês.
                </x-info-popover>
            </p>
            <p class="estado ok">{{ $monthName }} de {{ $year }} · {{ MeiReference::formatBrl($monthRevenue) }} no mês</p>
            <a class="btn-mini" href="{{ route('reports.monthly.pdf', ['business' => $business, 'year' => $year, 'month' => $month]) }}">Baixar o PDF de {{ $monthLower }}</a>
        </div>

        <div class="doc">
            <div class="ico">PDF</div>
            <h2>Receita por categoria</h2>
            <p>Vendas e serviços separados, como a DASN pede.</p>
            <p class="estado ok">{{ $year }} · {{ MeiReference::formatBrl($yearRevenue) }}</p>
            <a class="btn-mini" href="{{ route('reports.category.pdf', ['business' => $business, 'year' => $year]) }}">Baixar o PDF</a>
        </div>

        <div class="doc">
            <div class="ico">PDF</div>
            <h2>Resumo para a DASN</h2>
            <p>O que a declaração anual pede, já somado.</p>
            <p class="estado ok">Ano-calendário {{ $calendarYear }} · {{ MeiReference::formatBrl($dasnRevenue) }}</p>
            <a class="btn-mini" href="{{ route('reports.dasn.pdf', ['business' => $business, 'year' => $year]) }}">Baixar o PDF</a>
        </div>
    </div>

    <section class="secao">
        <div class="card">
            <div class="linha" style="border-top:none;">
                <div>
                    <div class="o-que">Exportar os prazos do ano</div>
                    <div class="detalhe">Os 12 vencimentos com o dia útil e a situação, para a agenda ou a planilha.</div>
                </div>
                <div class="lado" style="display:flex; gap:8px; flex-wrap:wrap;">
                    <a class="btn-mini" href="{{ route('export.ics', ['business' => $business, 'year' => $year]) }}">Exportar .ics</a>
                    <a class="btn-mini" href="{{ route('export.csv', ['business' => $business, 'year' => $year]) }}">Exportar CSV</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
