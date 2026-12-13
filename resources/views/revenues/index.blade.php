@extends('layouts.app', ['title' => 'Faturamento de '.$year])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;
    use App\Domain\Revenue\RevenueActivity;
    use App\Domain\Revenue\RevenueBand;
    use App\Domain\Revenue\RevenueInvoice;

    $limitReais = $summary['limit'] / 100;
    $warn80Cents = (int) round($summary['limit'] * 0.8);
    $bandLabel = match ($summary['band']) {
        RevenueBand::Ok => 'Dentro do limite',
        RevenueBand::Atencao => 'Atenção ao limite',
        RevenueBand::ExcessoTolerado => 'Acima do teto (até 20%)',
        RevenueBand::Desenquadramento => 'Acima da tolerância de 120%',
    };
    $pdfMonthName = strtolower(MeiReference::monthName($currentMonth));
@endphp

<div class="wrap" x-data="revenueMeter(@js($monthlyGrid), {{ $limitReais }})">
    <section class="pagina animar">
        <p class="eyebrow">
            Faturamento · {{ $year }} · teto MEI {{ MeiReference::formatBrl($summary['limit']) }}
            @if ($summary['is_proportional'])
                · proporcional
            @endif
        </p>
        <h1>
            Faturamento de {{ $year }}
            <x-info-popover label="Sobre os alertas do teto">
                Em 80% do teto o Dia 20 avisa. Em 100% é hora de falar com um contador. Em 2027 o teto sobe para R$ 110.000 (LC 238/2026).
            </x-info-popover>
        </h1>
        <i class="filete" aria-hidden="true"></i>
        <p class="lead">
            A receita bruta do ano, somada ao vivo.
            <x-info-popover label="O que o Dia 20 não faz">
                O Dia 20 só acompanha o total — não calcula imposto nem decide desenquadramento. Perto do teto, fale com um contador.
            </x-info-popover>
        </p>
    </section>

    <div class="card teto animar d1">
        <div class="numeros">
            <span class="total mono" x-text="formatBrl(total)">{{ MeiReference::formatBrl($summary['total']) }}</span>
            <span class="de">de {{ MeiReference::formatBrl($summary['limit']) }}@if ($summary['is_proportional']) (proporcional)@endif</span>
            <span class="pct" x-text="pct + '%'">{{ (int) round($summary['percentage']) }}%</span>
        </div>

        <div class="barra-wrap">
            <div class="barra"><i :style="'width:' + barWidth + '%'" style="width:{{ min(100, (int) round($summary['percentage'] / 1.2)) }}%;"></i></div>
            <div class="marca m80"></div>
            <div class="marca m100"></div>
        </div>

        <p class="falta">
            <template x-if="total >= limit">
                <span>Você atingiu o teto de <b x-text="formatBrl(limit)"></b>. Fale com um contador sobre o desenquadramento.</span>
            </template>
            <template x-if="total < limit">
                <span>Faltam <b x-text="formatBrl(remaining)">{{ MeiReference::formatBrl($summary['remaining']) }}</b> até o teto de {{ MeiReference::formatBrl($summary['limit']) }}.</span>
            </template>
        </p>

        <p class="alerta-teto">
            <b>{{ $bandLabel }}.</b>
            <template x-if="total >= tolerance120">
                <span> Acima de 120% do teto — procure um contador com urgência.</span>
            </template>
            <template x-if="total >= limit && total < tolerance120">
                <span> No teto ou acima: procure um contador antes do próximo DAS.</span>
            </template>
            <template x-if="total >= warn80 && total < limit">
                <span> Você passou dos 80% do teto ({{ MeiReference::formatBrl($warn80Cents) }}). Acompanhe mês a mês.</span>
            </template>
            <template x-if="total < warn80">
                <span> Faltam <b x-text="formatBrl(warn80 - total)"></b> para o aviso dos 80%.</span>
            </template>
        </p>

        <div class="legenda-teto">
            <span><b>80%</b> · {{ MeiReference::formatBrl($warn80Cents) }} — aviso</span>
            <span><b>100%</b> · {{ MeiReference::formatBrl($summary['limit']) }} — teto</span>
            <span><b>120%</b> · {{ MeiReference::formatBrl($summary['tolerance']) }} — desenquadramento</span>
            <span>Média mensal: <b x-text="formatBrl(average)">{{ MeiReference::formatBrl((int) round($summary['total'] / 12)) }}</b></span>
            <span>Valor para a DASN-SIMEI: <b>{{ MeiReference::formatBrl($summary['total']) }}</b></span>
        </div>

        <div class="ver">
            <a class="btn-mini" href="{{ route('reports.monthly.pdf', ['business' => $business, 'year' => $year, 'month' => $currentMonth]) }}">
                Baixar relatório mensal de {{ $pdfMonthName }} (PDF)
            </a>
            <a class="btn-mini" href="{{ route('revenues.csv', ['business' => $business, 'year' => $year]) }}">Exportar CSV</a>
            <div class="segmento" style="margin-left:auto;" role="group" aria-label="Ano do faturamento">
                <a href="{{ route('revenues.index', ['business' => $business, 'year' => $year - 1]) }}">{{ $year - 1 }}</a>
                <a href="{{ route('revenues.index', ['business' => $business, 'year' => $year]) }}" aria-current="page">{{ $year }}</a>
                <a href="{{ route('revenues.index', ['business' => $business, 'year' => $year + 1]) }}">{{ $year + 1 }}</a>
            </div>
        </div>
    </div>

    <section class="secao">
        <h2>
            Receita bruta, mês a mês
            <x-info-popover label="Sobre o relatório mensal">
                O relatório mensal de receitas brutas é obrigatório até o dia 20.
            </x-info-popover>
        </h2>
        <p class="sub">Os totais vêm dos lançamentos registrados.</p>

            <div class="tabela tabela-fat animar">
                <table>
                    <thead>
                        <tr>
                            <th>Mês</th>
                            <th class="num">Receita bruta (R$)</th>
                            <th>Destaque</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(m, idx) in months" :key="m.month">
                            <tr>
                                <td><div class="mes" x-text="m.label"></div></td>
                                <td class="num">
                                    <span class="mono" x-text="m.input"></span>
                                </td>
                                <td class="obs">
                                    <b x-show="maxIndex === idx" x-cloak>Maior mês até aqui</b>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        <p class="nota">Teto 2027 previsto em R$ 110.000,00 (LC 238/2026).</p>
    </section>

    <section class="secao" style="padding-top:10px;">
        <h2>Registrar receita</h2>
        <p class="sub">Para separar comércio e serviços ou informar nota fiscal e cliente.</p>

        <div x-data="revenueForm('{{ old('amount_brl', '') }}')" @if ($errors->any()) x-init="$nextTick(() => $refs.revenueDialog.showModal())" @endif>
            <button class="btn" type="button" @click="$refs.revenueDialog.showModal()">Nova receita</button>
            <dialog x-ref="revenueDialog" class="modal-backdrop" aria-labelledby="revenue-dialog-title" @click="if($event.target === $refs.revenueDialog) $refs.revenueDialog.close()">
                <div class="modal-panel">
                    <button type="button" class="modal-close" @click="$refs.revenueDialog.close()" aria-label="Fechar">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                    <h2 id="revenue-dialog-title" class="modal-title">Registrar receita</h2>
                    <div class="modal-body">
                                <form method="POST" action="{{ route('revenues.store', $business) }}" novalidate>
                                    @csrf
                                    <input type="hidden" name="amount_cents" :value="amountCents">
                                    <div class="duas-col">
                                        <div class="campo">
                                            <label for="received_on">Data do recebimento *</label>
                                            <input id="received_on" name="received_on" type="date" value="{{ old('received_on', $now->toDateString()) }}" max="{{ $now->toDateString() }}" required>
                                            @error('received_on') <p class="field-error">{{ $message }}</p> @enderror
                                        </div>
                                        <div class="campo">
                                            <label for="amount_brl">Valor recebido *</label>
                                            <input id="amount_brl" name="amount_brl" type="text" inputmode="numeric" autocomplete="off" placeholder="R$ 0,00" x-model="amountDisplay" @input="onAmountInput($event)" required>
                                            @error('amount_cents') <p class="field-error">{{ $message }}</p> @enderror
                                        </div>
                                        <div class="campo">
                                            <label for="activity">Atividade *</label>
                                            <x-combobox id="activity" name="activity" label="Atividade" :value="old('activity', $business->activity === 'comercio_industria' ? 'comercio_industria' : 'servicos')" :options="collect(RevenueActivity::cases())->mapWithKeys(fn ($act) => [$act->value => $act->label()])->all()" required />
                                            @error('activity') <p class="field-error">{{ $message }}</p> @enderror
                                        </div>
                                        <div class="campo">
                                            <label for="invoice">Documento fiscal *</label>
                                            <x-combobox id="invoice" name="invoice" label="Documento fiscal" :value="old('invoice', 'com_nota')" :options="collect(RevenueInvoice::cases())->mapWithKeys(fn ($inv) => [$inv->value => $inv->label()])->all()" required />
                                            @error('invoice') <p class="field-error">{{ $message }}</p> @enderror
                                        </div>
                                        <div class="campo">
                                            <label for="invoice_number">Número da nota (opcional)</label>
                                            <input id="invoice_number" name="invoice_number" type="text" value="{{ old('invoice_number') }}" maxlength="40" placeholder="Ex.: NF-100">
                                        </div>
                                        <div class="campo">
                                            <label for="customer_document">CPF ou CNPJ do cliente (opcional)</label>
                                            <input id="customer_document" name="customer_document" type="text" value="{{ old('customer_document') }}" maxlength="18" placeholder="Somente números">
                                            @error('customer_document') <p class="field-error">{{ $message }}</p> @enderror
                                        </div>
                                    </div>
                                    <div class="campo">
                                        <label for="note">Descrição ou observação (opcional)</label>
                                        <input id="note" name="note" type="text" value="{{ old('note') }}" maxlength="255" placeholder="Ex.: Serviço prestado ou venda">
                                    </div>
                                    <button class="btn" type="submit">Registrar receita</button>
                                </form>
                    </div>
                </div>
            </dialog>
        </div>
    </section>

    <section class="secao" style="padding-top:10px;">
        <h2>Lançamentos de {{ $year }}</h2>
        <p class="sub">Receita bruta no ano: <span class="mono" style="color:var(--ink);font-weight:600;">{{ MeiReference::formatBrl($summary['total']) }}</span></p>
        <div class="tabela ledger-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Descrição</th>
                        <th>Atividade</th>
                        <th class="num">Valor</th>
                        <th class="num col-acao">Ação</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($revenues as $revenue)
                        <tr>
                            <td class="venc">{{ $revenue->received_on->format('d/m/Y') }}</td>
                            <td>
                                <div class="mes">
                                    {{ $revenue->note ?: $revenue->activity->label() }}
                                    <small>{{ $revenue->invoice->label() }}@if($revenue->invoice_number) · Nota {{ $revenue->invoice_number }}@endif</small>
                                </div>
                            </td>
                            <td><span class="cat">{{ $revenue->activity->label() }}</span></td>
                            <td class="num"><span class="mov entrou">{{ MeiReference::formatBrl($revenue->amount_cents) }}</span></td>
                            <td class="num col-acao">
                                <button
                                    type="button"
                                    class="btn-mini"
                                    @click="$dispatch('dia20-confirm', {
                                        title: 'Remover receita?',
                                        message: 'Essa ação não pode ser desfeita.',
                                        confirmLabel: 'Remover receita',
                                        cancelLabel: 'Cancelar',
                                        danger: true,
                                        action: '{{ route('revenues.destroy', ['business' => $business, 'revenue' => $revenue]) }}',
                                        method: 'DELETE',
                                        trigger: $el
                                    })"
                                >Remover</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="vazio">Nenhuma receita lançada em {{ $year }}.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
