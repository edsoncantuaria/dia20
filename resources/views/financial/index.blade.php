@extends('layouts.app', ['title' => __('Financeiro').' · '.__(':month de :year', ['month' => $monthName, 'year' => $year])])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;

    $todayFormatted = MeiReference::formatLongDate($now);
    $monthLower = MeiReference::monthInline($month);
@endphp

<div class="wrap" x-data="{ tipo: '{{ old('_tipo', 'entrou') }}' }" @if ($errors->any()) x-init="$nextTick(() => $refs.addDialog.showModal())" @endif>
    <section class="pagina animar">
        <p class="eyebrow">{{ __('Receitas e despesas') }} · {{ $business->name }} · <span class="hoje">{{ __('hoje, :date', ['date' => $todayFormatted]) }}</span></p>
        <h1>{{ __('O que entrou e o que saiu.') }}</h1>
        <i class="filete" aria-hidden="true"></i>
        <p class="lead">
            {{ __('O caixa do mês, em uma tela.') }}
            <x-info-popover :label="__('Para que serve o financeiro')">
                {{ __('As receitas daqui alimentam o faturamento e o resumo da DASN. As despesas ajudam no controle do caixa e na simulação do Imposto de Renda.') }}
            </x-info-popover>
        </p>
    </section>

    <div class="resumo-fin animar d1">
        <div class="cel">
            <div class="rot">{{ __('Entrou em :month', ['month' => $monthLower]) }}</div>
            <div class="val entrou">{{ MeiReference::formatBrl($totalIn) }}</div>
        </div>
        <div class="cel">
            <div class="rot">{{ __('Saiu em :month', ['month' => $monthLower]) }}</div>
            <div class="val saiu">{{ MeiReference::formatBrl($totalOut) }}</div>
        </div>
        <div class="cel">
            <div class="rot">{{ __('Saldo do mês') }}</div>
            <div class="val saldo">{{ MeiReference::formatBrl($balance) }}</div>
        </div>
    </div>

    <div style="margin-bottom:20px;">
        <button class="btn" type="button" @click="$refs.addDialog.showModal()">{{ __('Novo lançamento') }}</button>
    </div>
    <dialog x-ref="addDialog" class="modal-backdrop" aria-labelledby="add-entry-title" @click="if($event.target === $refs.addDialog) $refs.addDialog.close()">
        <div class="modal-panel">
            <button type="button" class="modal-close" @click="$refs.addDialog.close()" aria-label="{{ __('Fechar') }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
            <h2 id="add-entry-title" class="modal-title">{{ __('Adicionar lançamento') }}</h2>
            <div class="modal-body">
                <form
                    class="form-rapido"
                    method="POST"
                    :action="tipo === 'entrou' ? '{{ route('financial.revenues.store', $business) }}' : '{{ route('expenses.store', $business) }}'"
                    action="{{ route('financial.revenues.store', $business) }}"
                >
                    @csrf
                    <input type="hidden" name="_tipo" :value="tipo">

                    <div class="campo">
                        <label for="f-desc">{{ __('Descrição') }}</label>
                        <input type="text" id="f-desc" name="description" value="{{ old('description') }}" placeholder="{{ __('Ex.: Encomenda ou aluguel') }}" required autocomplete="off">
                    </div>

                    <div class="campo">
                        <label for="f-valor">{{ __('Valor (R$)') }}</label>
                        <input type="text" id="f-valor" name="amount_brl" value="{{ old('amount_brl') }}" inputmode="decimal" placeholder="0,00" required autocomplete="off">
                    </div>

                    <div class="campo">
                        <label for="f-data">{{ __('Data') }}</label>
                        <input
                            type="date"
                            id="f-data"
                            :name="tipo === 'entrou' ? 'received_on' : 'spent_on'"
                            name="received_on"
                            value="{{ old('received_on', old('spent_on', $defaultDate)) }}"
                            max="{{ $now->toDateString() }}"
                            required
                        >
                    </div>

                    <div class="campo">
                        <label for="f-cat">{{ __('Categoria') }}</label>
                        <x-combobox id="f-cat" name="category" :label="__('Categoria')" :value="old('category', $categories[0] ?? '')" :options="collect($categories)->mapWithKeys(fn ($cat) => [$cat => __($cat)])->all()" />
                    </div>

                    <div class="campo">
                        <span style="display:block;font-weight:600;font-size:13px;margin-bottom:7px;color:var(--ink);">{{ __('Tipo') }}</span>
                        <div class="tipo-seg" role="group" aria-label="{{ __('Tipo do lançamento') }}">
                            <button type="button" :aria-pressed="tipo === 'entrou' ? 'true' : 'false'" @click="tipo = 'entrou'">{{ __('Receita') }}</button>
                            <button type="button" :aria-pressed="tipo === 'saiu' ? 'true' : 'false'" @click="tipo = 'saiu'">{{ __('Despesa') }}</button>
                        </div>
                    </div>

                    <button class="btn" type="submit">{{ __('Adicionar') }}</button>
                </form>
            </div>
        </div>
    </dialog>

    <div class="card animar d2" style="padding: 8px 28px 22px;">
        <div class="linha" style="border-top:none;">
            <h2 style="font-size:16px;">{{ __(':month de :year', ['month' => $monthName, 'year' => $year]) }}</h2>
            <div style="margin-left:auto; display:flex; gap:8px;">
                <a class="nav-mes-btn" href="{{ route('financial.index', ['business' => $business, 'year' => $prevYear, 'mes' => $prevMonth]) }}">← {{ $prevMonthName }}<span class="sr-only"> {{ __('(mês anterior)') }}</span></a>
                <a class="nav-mes-btn" href="{{ route('financial.index', ['business' => $business, 'year' => $nextYear, 'mes' => $nextMonth]) }}">{{ $nextMonthName }} →<span class="sr-only"> {{ __('(próximo mês)') }}</span></a>
            </div>
        </div>

        <div class="tabela" style="border:none; border-radius:0;">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Lançamento') }}</th>
                        <th>{{ __('Categoria') }}</th>
                        <th class="num">{{ __('Valor') }}</th>
                        <th class="num col-acao">{{ __('Ação') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td>
                                <div class="mes">
                                    {{ $entry['description'] }}
                                    <small>{{ $entry['date_label'] }}</small>
                                </div>
                            </td>
                            <td><span class="cat">{{ __($entry['category']) }}</span></td>
                            <td class="num">
                                @if ($entry['type'] === 'in')
                                    <span class="mov entrou">+ {{ MeiReference::formatBrl($entry['amount_cents']) }}</span>
                                @else
                                    <span class="mov saiu">− {{ MeiReference::formatBrl($entry['amount_cents']) }}</span>
                                @endif
                            </td>
                            <td class="num col-acao">
                                <button
                                    type="button"
                                    class="btn-mini"
                                    @click="$dispatch('dia20-confirm', {
                                        title: @js(__('Remover lançamento?')),
                                        message: @js(__('Essa ação não pode ser desfeita.')),
                                        confirmLabel: @js(__('Remover')),
                                        cancelLabel: @js(__('Cancelar')),
                                        danger: true,
                                        action: '{{ $entry['delete_url'] }}',
                                        method: 'DELETE',
                                        trigger: $el
                                    })"
                                >{{ __('Remover') }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="vazio">{{ __('Sem lançamentos em :month ainda.', ['month' => $monthLower]) }}</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="resumo-linha">
        {{ __('O relatório mensal de receitas brutas é obrigatório até o dia 20 — baixe em') }}
        <a href="{{ route('revenues.index', ['business' => $business, 'year' => $year]) }}">{{ __('Faturamento') }}</a>.
    </p>
</div>
@endsection
