@extends('layouts.app', ['title' => 'Simulador de crédito'])

@section('content')
@php
    $navBusiness = auth()->user()?->businesses()->first();
    $currentYear = (int) now('America/Sao_Paulo')->format('Y');
@endphp

<div class="wrap" x-data="creditSimulator()">
    <section class="pagina animar">
        <p class="eyebrow">Simulador · taxa de exemplo 1,89% ao mês</p>
        <h1>Quanto custa um crédito.</h1>
        <p class="lead">
            Veja o tamanho da parcela antes de pedir.
            <x-info-popover label="Sobre a simulação">
                Simulação pelo sistema Price com taxa de exemplo — não é uma oferta de crédito nem aprovação.
            </x-info-popover>
        </p>
    </section>

    <div class="sim-grid">
        <div class="card animar d1">
            <div class="campo">
                <label for="sim-valor">
                    Quanto você precisa?
                    <span class="faixa-val" x-text="brl(valor)">R$ 5.000,00</span>
                </label>
                <input type="range" id="sim-valor" min="1000" max="30000" step="500" x-model.number="valor">
                <div style="display:flex; justify-content:space-between; color:var(--muted); font-size:13px; margin-top:4px;">
                    <span>R$ 1.000</span>
                    <span>R$ 30.000</span>
                </div>
            </div>

            <div class="campo">
                <label for="sim-parcelas">Em quantas parcelas?</label>
                <select id="sim-parcelas" x-model.number="parcelas">
                    <option value="6">6x</option>
                    <option value="12">12x</option>
                    <option value="18">18x</option>
                    <option value="24">24x</option>
                </select>
            </div>

            <div class="campo" style="margin-bottom:0;">
                <span style="display:block;font-weight:600;font-size:14.5px;margin-bottom:7px;">Taxa</span>
                <p style="font-size:15px;">
                    1,89% ao mês (taxa de exemplo · Tabela Price).
                    <x-info-popover label="Sobre a taxa">
                        O banco ou a financeira define a taxa real na análise — e ela muda com o seu histórico e garantias.
                    </x-info-popover>
                </p>
            </div>
        </div>

        <div class="card sim-resultado animar d2">
            <p class="eyebrow" style="margin-bottom:14px;">Parcela estimada</p>
            <div class="valor-parc">
                <span x-text="brl(parcela)">R$ 469,61</span> <small>/mês</small>
            </div>
            <div class="kv" style="margin-top:18px;">
                <span class="k">Parcelas</span>
                <span class="v" x-text="parcelas + 'x'">12x</span>
            </div>
            <div class="kv">
                <span class="k">Total a pagar</span>
                <span class="v mono" x-text="brl(total)">R$ 5.635,32</span>
            </div>
            <div class="kv">
                <span class="k">Custo do crédito</span>
                <span class="v mono" x-text="brl(custo)">R$ 635,32</span>
            </div>
            <p class="nota">
                <span class="tag-exemplo">Exemplo</span>
                Não é oferta de crédito.
                @if ($navBusiness)
                    Veja seu saldo mensal em <a href="{{ route('financial.index', ['business' => $navBusiness, 'year' => $currentYear]) }}">Financeiro</a>.
                @else
                    A parcela cabe se sobrar depois do DAS e das contas fixas.
                @endif
            </p>
        </div>
    </div>
</div>
@endsection
