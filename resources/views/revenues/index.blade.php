@extends('layouts.app', ['title' => __('Faturamento de :year', ['year' => $year])])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;
    use App\Domain\Revenue\RevenueActivity;
    use App\Domain\Revenue\RevenueBand;
    use App\Domain\Revenue\RevenueInvoice;

    $limitReais = $summary['limit'] / 100;
    $warn80Cents = (int) round($summary['limit'] * 0.8);
    $bandLabel = match ($summary['band']) {
        RevenueBand::Ok => __('Dentro do limite'),
        RevenueBand::Atencao => __('Atenção ao limite'),
        RevenueBand::ExcessoTolerado => __('Acima do teto (até 20%)'),
        RevenueBand::Desenquadramento => __('Acima da tolerância de 120%'),
    };
    $pdfMonthName = MeiReference::monthInline($currentMonth);
@endphp

<div class="wrap" x-data="revenueMeter(@js($monthlyGrid), {{ $limitReais }})">
    <section class="pagina animar">
        <p class="eyebrow">
            {{ __('Faturamento') }} · {{ $year }} · {{ __('teto MEI :value', ['value' => MeiReference::formatBrl($summary['limit'])]) }}
            @if ($summary['is_proportional'])
                · {{ __('proporcional') }}
            @endif
        </p>
        <h1>
            {{ __('Faturamento de :year', ['year' => $year]) }}
            <x-info-popover :label="__('Sobre os alertas do teto')">
                {{ __('Em 80% do teto o Dia 20 avisa. Em 100% é hora de falar com um contador. Em 2027 o teto sobe para R$ 110.000 (LC 238/2026).') }}
            </x-info-popover>
        </h1>
        <i class="filete" aria-hidden="true"></i>
        <p class="lead">
            {{ __('A receita bruta do ano, somada ao vivo.') }}
            <x-info-popover :label="__('O que o Dia 20 não faz')">
                {{ __('O Dia 20 só acompanha o total — não calcula imposto nem decide desenquadramento. Perto do teto, fale com um contador.') }}
            </x-info-popover>
        </p>
    </section>

    <div class="card teto animar d1">
        <div class="numeros">
            <span class="total mono" x-text="formatBrl(total)">{{ MeiReference::formatBrl($summary['total']) }}</span>
            <span class="de">{{ __('de :value', ['value' => MeiReference::formatBrl($summary['limit'])]) }}@if ($summary['is_proportional']) ({{ __('proporcional') }})@endif</span>
            <span class="pct" x-text="pct + '%'">{{ (int) round($summary['percentage']) }}%</span>
        </div>

        <div class="barra-wrap">
            <div class="barra"><i :style="'width:' + barWidth + '%'" style="width:{{ min(100, (int) round($summary['percentage'] / 1.2)) }}%;"></i></div>
            <div class="marca m80"></div>
            <div class="marca m100"></div>
        </div>

        <p class="falta">
            <template x-if="total >= limit">
                <span>{!! __('Teto de <b x-text="formatBrl(limit)"></b> atingido. Fale com um contador sobre o desenquadramento.') !!}</span>
            </template>
            <template x-if="total < limit">
                <span>{!! __('Faltam <b x-text="formatBrl(remaining)">:remaining</b> até o teto de :limit.', ['remaining' => e(MeiReference::formatBrl($summary['remaining'])), 'limit' => e(MeiReference::formatBrl($summary['limit']))]) !!}</span>
            </template>
        </p>

        <p class="alerta-teto">
            <b>{{ $bandLabel }}.</b>
            <template x-if="total >= tolerance120">
                <span> {{ __('Acima de 120% do teto — procure um contador com urgência.') }}</span>
            </template>
            <template x-if="total >= limit && total < tolerance120">
                <span> {{ __('No teto ou acima: procure um contador antes do próximo DAS.') }}</span>
            </template>
            <template x-if="total >= warn80 && total < limit">
                <span> {{ __('Você passou dos 80% do teto (:value). Acompanhe mês a mês.', ['value' => MeiReference::formatBrl($warn80Cents)]) }}</span>
            </template>
            <template x-if="total < warn80">
                <span> {!! __('Faltam <b x-text="formatBrl(warn80 - total)"></b> para o aviso dos 80%.') !!}</span>
            </template>
        </p>

        <div class="legenda-teto">
            <span><b>80%</b> · {{ MeiReference::formatBrl($warn80Cents) }} — {{ __('aviso') }}</span>
            <span><b>100%</b> · {{ MeiReference::formatBrl($summary['limit']) }} — {{ __('teto') }}</span>
            <span><b>120%</b> · {{ MeiReference::formatBrl($summary['tolerance']) }} — {{ __('desenquadramento') }}</span>
            <span>{{ __('Média mensal:') }} <b x-text="formatBrl(average)">{{ MeiReference::formatBrl((int) round($summary['total'] / 12)) }}</b></span>
            <span>{{ __('Valor para a DASN-SIMEI:') }} <b>{{ MeiReference::formatBrl($summary['total']) }}</b></span>
        </div>

        <div class="ver">
            <a class="btn-mini" href="{{ route('reports.monthly.pdf', ['business' => $business, 'year' => $year, 'month' => $currentMonth]) }}">
                {{ __('Baixar relatório mensal de :month (PDF)', ['month' => $pdfMonthName]) }}
            </a>
            <a class="btn-mini" href="{{ route('revenues.csv', ['business' => $business, 'year' => $year]) }}">{{ __('Exportar CSV') }}</a>
            <div class="segmento" style="margin-left:auto;" role="group" aria-label="{{ __('Ano do faturamento') }}">
                <a href="{{ route('revenues.index', ['business' => $business, 'year' => $year - 1]) }}">{{ $year - 1 }}</a>
                <a href="{{ route('revenues.index', ['business' => $business, 'year' => $year]) }}" aria-current="page">{{ $year }}</a>
                <a href="{{ route('revenues.index', ['business' => $business, 'year' => $year + 1]) }}">{{ $year + 1 }}</a>
            </div>
        </div>
    </div>

    <section class="secao">
        <h2>
            {{ __('Receita bruta, mês a mês') }}
            <x-info-popover :label="__('Sobre o relatório mensal')">
                {{ __('O relatório mensal de receitas brutas é obrigatório até o dia 20.') }}
            </x-info-popover>
        </h2>
        <p class="sub">{{ __('Os totais vêm dos lançamentos registrados.') }}</p>

            <div class="tabela tabela-fat animar">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('Mês') }}</th>
                            <th class="num">{{ __('Receita bruta (R$)') }}</th>
                            <th>{{ __('Destaque') }}</th>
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
                                    <b x-show="maxIndex === idx" x-cloak>{{ __('Maior mês até aqui') }}</b>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        <p class="nota">{{ __('Teto 2027 previsto em R$ 110.000,00 (LC 238/2026).') }}</p>
    </section>

    <section class="secao" style="padding-top:10px;">
        <h2>{{ __('Registrar receita') }}</h2>
        <p class="sub">{{ __('Para separar comércio e serviços ou informar nota fiscal e cliente.') }}</p>

        <div x-data="revenueForm('{{ old('amount_brl', '') }}')" @if ($errors->any()) x-init="$nextTick(() => $refs.revenueDialog.showModal())" @endif>
            <button class="btn" type="button" @click="$refs.revenueDialog.showModal()">{{ __('Nova receita') }}</button>
            <dialog x-ref="revenueDialog" class="modal-backdrop" aria-labelledby="revenue-dialog-title" @click="if($event.target === $refs.revenueDialog) $refs.revenueDialog.close()">
                <div class="modal-panel">
                    <button type="button" class="modal-close" @click="$refs.revenueDialog.close()" aria-label="{{ __('Fechar') }}">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                    <h2 id="revenue-dialog-title" class="modal-title">{{ __('Registrar receita') }}</h2>
                    <div class="modal-body">
                                <form method="POST" action="{{ route('revenues.store', $business) }}" novalidate>
                                    @csrf
                                    <input type="hidden" name="amount_cents" :value="amountCents">
                                    <div class="duas-col">
                                        <div class="campo">
                                            <label for="received_on">{{ __('Data do recebimento *') }}</label>
                                            <input id="received_on" name="received_on" type="date" value="{{ old('received_on', $now->toDateString()) }}" max="{{ $now->toDateString() }}" required>
                                            @error('received_on') <p class="field-error">{{ $message }}</p> @enderror
                                        </div>
                                        <div class="campo">
                                            <label for="amount_brl">{{ __('Valor recebido *') }}</label>
                                            <input id="amount_brl" name="amount_brl" type="text" inputmode="numeric" autocomplete="off" placeholder="R$ 0,00" x-model="amountDisplay" @input="onAmountInput($event)" required>
                                            @error('amount_cents') <p class="field-error">{{ $message }}</p> @enderror
                                        </div>
                                        <div class="campo">
                                            <label for="activity">{{ __('Atividade *') }}</label>
                                            <x-combobox id="activity" name="activity" :label="__('Atividade')" :value="old('activity', $business->activity === 'comercio_industria' ? 'comercio_industria' : 'servicos')" :options="collect(RevenueActivity::cases())->mapWithKeys(fn ($act) => [$act->value => $act->label()])->all()" required />
                                            @error('activity') <p class="field-error">{{ $message }}</p> @enderror
                                        </div>
                                        <div class="campo">
                                            <label for="invoice">{{ __('Documento fiscal *') }}</label>
                                            <x-combobox id="invoice" name="invoice" :label="__('Documento fiscal')" :value="old('invoice', 'com_nota')" :options="collect(RevenueInvoice::cases())->mapWithKeys(fn ($inv) => [$inv->value => $inv->label()])->all()" required />
                                            @error('invoice') <p class="field-error">{{ $message }}</p> @enderror
                                        </div>
                                        <div class="campo">
                                            <label for="invoice_number">{{ __('Número da nota (opcional)') }}</label>
                                            <input id="invoice_number" name="invoice_number" type="text" value="{{ old('invoice_number') }}" maxlength="40" placeholder="{{ __('Ex.: NF-100') }}">
                                        </div>
                                        <div class="campo">
                                            <label for="customer_document">{{ __('CPF ou CNPJ do cliente (opcional)') }}</label>
                                            <input id="customer_document" name="customer_document" type="text" value="{{ old('customer_document') }}" maxlength="18" placeholder="{{ __('Somente números') }}">
                                            @error('customer_document') <p class="field-error">{{ $message }}</p> @enderror
                                        </div>
                                    </div>
                                    <div class="campo">
                                        <label for="note">{{ __('Descrição ou observação (opcional)') }}</label>
                                        <input id="note" name="note" type="text" value="{{ old('note') }}" maxlength="255" placeholder="{{ __('Ex.: Serviço prestado ou venda') }}">
                                    </div>
                                    <button class="btn" type="submit">{{ __('Registrar receita') }}</button>
                                </form>
                    </div>
                </div>
            </dialog>
        </div>
    </section>

    <section class="secao" style="padding-top:10px;">
        <h2>{{ __('Lançamentos de :year', ['year' => $year]) }}</h2>
        <p class="sub">{{ __('Receita bruta no ano:') }} <span class="mono" style="color:var(--ink);font-weight:600;">{{ MeiReference::formatBrl($summary['total']) }}</span></p>
        <div class="tabela ledger-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Data') }}</th>
                        <th>{{ __('Descrição') }}</th>
                        <th>{{ __('Atividade') }}</th>
                        <th class="num">{{ __('Valor') }}</th>
                        <th class="num col-acao">{{ __('Ação') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($revenues as $revenue)
                        <tr>
                            <td class="venc">{{ $revenue->received_on->format('d/m/Y') }}</td>
                            <td>
                                <div class="mes">
                                    {{ $revenue->note ?: $revenue->activity->label() }}
                                    <small>{{ $revenue->invoice->label() }}@if($revenue->invoice_number) · {{ __('Nota :number', ['number' => $revenue->invoice_number]) }}@endif</small>
                                </div>
                            </td>
                            <td><span class="cat">{{ $revenue->activity->label() }}</span></td>
                            <td class="num"><span class="mov entrou">{{ MeiReference::formatBrl($revenue->amount_cents) }}</span></td>
                            <td class="num col-acao">
                                <button
                                    type="button"
                                    class="btn-mini"
                                    @click="$dispatch('dia20-confirm', {
                                        title: @js(__('Remover receita?')),
                                        message: @js(__('Essa ação não pode ser desfeita.')),
                                        confirmLabel: @js(__('Remover receita')),
                                        cancelLabel: @js(__('Cancelar')),
                                        danger: true,
                                        action: '{{ route('revenues.destroy', ['business' => $business, 'revenue' => $revenue]) }}',
                                        method: 'DELETE',
                                        trigger: $el
                                    })"
                                >{{ __('Remover') }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="vazio">{{ __('Nenhuma receita lançada em :year.', ['year' => $year]) }}</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
