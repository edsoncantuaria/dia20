@extends('layouts.app', ['title' => __('Notas fiscais')])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;

    $monthLower = MeiReference::monthInline($month);
@endphp

<div class="wrap">
    <section class="pagina animar">
        <p class="eyebrow">{{ __('Notas fiscais') }} · {{ __(':month de :year', ['month' => $monthLower, 'year' => $year]) }}</p>
        <h1>{{ __('Notas fiscais, organizadas.') }}</h1>
        <p class="lead">
            {{ __('Emissão no portal oficial; organização do XML e do registro manual aqui.') }}
            <x-info-popover :label="__('Onde emitir a NFS-e')">
                {{ __('A NFS-e oficial é emitida no portal do governo (Emissor Nacional). O registro aqui alimenta o faturamento do mês.') }}
            </x-info-popover>
        </p>
    </section>

    <section class="secao animar d1" style="padding-top:0;">
        <div class="passos">
            <div class="passo">
                <div class="n">1</div>
                <h2>{{ __('Abra o Emissor Nacional') }}</h2>
                <p><a href="{{ MeiReference::NFSE_URL }}" target="_blank" rel="noopener">{{ __('Portal da NFS-e ↗') }}</a> — {{ __('acesso com conta gov.br (nível Prata ou Ouro) ou certificado digital.') }}</p>
            </div>
            <div class="passo">
                <div class="n">2</div>
                <h2>{{ __('Preencha cliente e serviço') }}</h2>
                <p>{{ __('CPF ou CNPJ do cliente, descrição do serviço e o valor. Para MEI, os tributos já vêm preenchidos.') }}</p>
            </div>
            <div class="passo">
                <div class="n">3</div>
                <h2>{{ __('Organize aqui') }}</h2>
                <p>
                    {{ __('Envie o XML abaixo ou registre manualmente.') }}
                    <x-info-popover :label="__('Quando a nota é obrigatória')">
                        {{ __('Venda para pessoa física: a nota é opcional, salvo se o cliente pedir. Para empresa (PJ), é obrigatória.') }}
                    </x-info-popover>
                </p>
            </div>
        </div>
    </section>

    @include('invoices._documents')

    <form class="card form-rapido form-nota animar d1" method="POST" action="{{ route('invoices.store', $business) }}">
        @csrf
        <div class="campo">
            <label for="n-desc">{{ __('Descrição do serviço') }}</label>
            <input type="text" id="n-desc" name="description" value="{{ old('description') }}" placeholder="{{ __('Ex.: Confecção de vestido sob medida') }}" required autocomplete="off">
        </div>
        <div class="campo">
            <label for="n-cliente">{{ __('Cliente') }}</label>
            <input type="text" id="n-cliente" name="client" value="{{ old('client') }}" placeholder="{{ __('Nome ou empresa') }}" autocomplete="off">
        </div>
        <div class="campo">
            <label for="n-valor">{{ __('Valor (R$)') }}</label>
            <input type="text" id="n-valor" name="amount_brl" value="{{ old('amount_brl') }}" inputmode="decimal" placeholder="0,00" required autocomplete="off">
        </div>
        <div class="campo">
            <label for="n-data">{{ __('Data') }}</label>
            <input type="date" id="n-data" name="issued_on" value="{{ old('issued_on', $now->toDateString()) }}" max="{{ $now->toDateString() }}" required>
        </div>
        <button class="btn" type="submit">{{ __('Registrar nota') }}</button>
    </form>

    <div class="card animar d2" style="padding: 8px 28px 22px;">
        <div class="linha" style="border-top:none;">
            <h2 style="font-size:16px;">{{ __('Notas de :month', ['month' => $monthLower]) }}</h2>
            <div class="lado">
                <div class="data">{{ MeiReference::formatBrl($totalInvoices) }}</div>
                <div class="muted" style="font-size:13px;">
                    {{ $invoices->count() }} {{ $invoices->count() === 1 ? __('nota em :month', ['month' => $monthLower]) : __('notas em :month', ['month' => $monthLower]) }}
                </div>
            </div>
        </div>
        <div class="tabela" style="border:none; border-radius:0;">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Nota') }}</th>
                        <th>{{ __('Serviço') }}</th>
                        <th class="num">{{ __('Valor') }}</th>
                        <th class="num col-acao">{{ __('Ação') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $inv)
                        <tr>
                            <td class="mono">NFS-e {{ $inv->invoice_number ?: $inv->id }}</td>
                            <td>
                                <div class="mes">
                                    {{ $inv->note ?: $inv->activity->label() }}
                                    <small>{{ $inv->received_on->format('d/m/Y') }}</small>
                                </div>
                            </td>
                            <td class="num"><span class="mov entrou">{{ MeiReference::formatBrl($inv->amount_cents) }}</span></td>
                            <td class="num col-acao">
                                <button
                                    type="button"
                                    class="btn-mini"
                                    @click="$dispatch('dia20-confirm', {
                                        title: @js(__('Remover nota?')),
                                        message: @js(__('O registro será removido também do faturamento do mês.')),
                                        confirmLabel: @js(__('Remover')),
                                        cancelLabel: @js(__('Cancelar')),
                                        danger: true,
                                        action: '{{ route('revenues.destroy', ['business' => $business, 'revenue' => $inv]) }}',
                                        method: 'DELETE',
                                        trigger: $el
                                    })"
                                >{{ __('Remover') }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="vazio">{{ __('Nenhuma nota registrada em :month de :year.', ['month' => $monthLower, 'year' => $year]) }}</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="resumo-linha">
        {{ __('Total em notas no mês:') }} <b>{{ MeiReference::formatBrl($totalInvoices) }}</b> ({{ __('faturamento total do mês: :value', ['value' => MeiReference::formatBrl($totalMonthRevenue)]) }}).
        <x-info-popover :label="__('Sobre a NF-e')">
            {{ __('Venda de mercadoria usa NF-e, emitida no sistema da Secretaria da Fazenda do seu estado.') }}
        </x-info-popover>
    </p>
</div>
@endsection
