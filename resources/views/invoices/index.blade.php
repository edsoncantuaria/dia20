@extends('layouts.app', ['title' => 'Notas fiscais'])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;

    $monthLower = strtolower($monthName);
@endphp

<div class="wrap">
    <section class="pagina animar">
        <p class="eyebrow">Notas fiscais · {{ $monthLower }} de {{ $year }}</p>
        <h1>Notas fiscais, organizadas.</h1>
        <p class="lead">
            Emissão no portal oficial; organização do XML e do registro manual aqui.
            <x-info-popover label="Onde emitir a NFS-e">
                A NFS-e oficial é emitida no portal do governo (Emissor Nacional). O registro aqui alimenta o faturamento do mês.
            </x-info-popover>
        </p>
    </section>

    <section class="secao animar d1" style="padding-top:0;">
        <div class="passos">
            <div class="passo">
                <div class="n">1</div>
                <h2>Abra o Emissor Nacional</h2>
                <p>No <a href="{{ MeiReference::NFSE_URL }}" target="_blank" rel="noopener">portal da NFS-e ↗</a>, com a conta gov.br (nível Prata ou Ouro) ou certificado digital.</p>
            </div>
            <div class="passo">
                <div class="n">2</div>
                <h2>Preencha cliente e serviço</h2>
                <p>CPF ou CNPJ do cliente, descrição do serviço e o valor. Para MEI, os tributos já vêm preenchidos.</p>
            </div>
            <div class="passo">
                <div class="n">3</div>
                <h2>Organize aqui</h2>
                <p>
                    Envie o XML abaixo ou registre manualmente.
                    <x-info-popover label="Quando a nota é obrigatória">
                        Venda para pessoa física: a nota é opcional, salvo se o cliente pedir. Para empresa (PJ), é obrigatória.
                    </x-info-popover>
                </p>
            </div>
        </div>
    </section>

    @include('invoices._documents')

    <form class="card form-rapido form-nota animar d1" method="POST" action="{{ route('invoices.store', $business) }}">
        @csrf
        <div class="campo">
            <label for="n-desc">Descrição do serviço</label>
            <input type="text" id="n-desc" name="description" value="{{ old('description') }}" placeholder="Ex.: Confecção de vestido sob medida" required autocomplete="off">
        </div>
        <div class="campo">
            <label for="n-cliente">Cliente</label>
            <input type="text" id="n-cliente" name="client" value="{{ old('client') }}" placeholder="Nome ou empresa" autocomplete="off">
        </div>
        <div class="campo">
            <label for="n-valor">Valor (R$)</label>
            <input type="text" id="n-valor" name="amount_brl" value="{{ old('amount_brl') }}" inputmode="decimal" placeholder="0,00" required autocomplete="off">
        </div>
        <div class="campo">
            <label for="n-data">Data</label>
            <input type="date" id="n-data" name="issued_on" value="{{ old('issued_on', $now->toDateString()) }}" max="{{ $now->toDateString() }}" required>
        </div>
        <button class="btn" type="submit">Registrar nota</button>
    </form>

    <div class="card animar d2" style="padding: 8px 28px 22px;">
        <div class="linha" style="border-top:none;">
            <h2 style="font-size:16px;">Notas de {{ $monthLower }}</h2>
            <div class="lado">
                <div class="data">{{ MeiReference::formatBrl($totalInvoices) }}</div>
                <div class="muted" style="font-size:13px;">
                    {{ $invoices->count() }} {{ $invoices->count() === 1 ? 'nota' : 'notas' }} em {{ $monthLower }}
                </div>
            </div>
        </div>
        <div class="tabela" style="border:none; border-radius:0;">
            <table>
                <thead>
                    <tr>
                        <th>Nota</th>
                        <th>Serviço</th>
                        <th class="num">Valor</th>
                        <th class="num col-acao">Ação</th>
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
                                        title: 'Remover nota?',
                                        message: 'O registro será removido também do faturamento do mês.',
                                        confirmLabel: 'Remover',
                                        cancelLabel: 'Cancelar',
                                        danger: true,
                                        action: '{{ route('revenues.destroy', ['business' => $business, 'revenue' => $inv]) }}',
                                        method: 'DELETE',
                                        trigger: $el
                                    })"
                                >Remover</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="vazio">Nenhuma nota registrada em {{ $monthLower }} de {{ $year }}.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="resumo-linha">
        Total em notas no mês: <b>{{ MeiReference::formatBrl($totalInvoices) }}</b> (faturamento total do mês: {{ MeiReference::formatBrl($totalMonthRevenue) }}).
        <x-info-popover label="Sobre a NF-e">
            Venda de mercadoria usa NF-e, emitida no sistema da Secretaria da Fazenda do seu estado.
        </x-info-popover>
    </p>
</div>
@endsection
