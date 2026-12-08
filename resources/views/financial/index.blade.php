@extends('layouts.app', ['title' => 'Financeiro · '.$monthName.' de '.$year])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;

    $todayFormatted = $now->format('j').' de '.strtolower(MeiReference::monthName((int) $now->format('n'))).' de '.$now->format('Y');
    $monthLower = strtolower($monthName);
@endphp

<div class="wrap" x-data="{ tipo: '{{ old('_tipo', 'entrou') }}' }">
    <section class="pagina animar">
        <p class="eyebrow">Receitas e despesas · {{ $business->name }} · <span class="hoje">hoje, {{ $todayFormatted }}</span></p>
        <h1>O que entrou e o que saiu.</h1>
        <p class="lead">
            O caixa do mês, em uma tela.
            <x-info-popover label="Para que serve o financeiro">
                As receitas daqui alimentam o faturamento e o resumo da DASN. As despesas ajudam no controle do caixa e na simulação do Imposto de Renda.
            </x-info-popover>
        </p>
    </section>

    <div class="resumo-fin animar d1">
        <div class="cel">
            <div class="rot">Entrou em {{ $monthLower }}</div>
            <div class="val entrou">{{ MeiReference::formatBrl($totalIn) }}</div>
        </div>
        <div class="cel">
            <div class="rot">Saiu em {{ $monthLower }}</div>
            <div class="val saiu">{{ MeiReference::formatBrl($totalOut) }}</div>
        </div>
        <div class="cel">
            <div class="rot">Saldo do mês</div>
            <div class="val saldo">{{ MeiReference::formatBrl($balance) }}</div>
        </div>
    </div>

    <form
        class="card form-rapido animar d1"
        method="POST"
        :action="tipo === 'entrou' ? '{{ route('financial.revenues.store', $business) }}' : '{{ route('expenses.store', $business) }}'"
        action="{{ route('financial.revenues.store', $business) }}"
    >
        @csrf
        <input type="hidden" name="_tipo" :value="tipo">

        <div class="campo">
            <label for="f-desc">Descrição</label>
            <input type="text" id="f-desc" name="description" value="{{ old('description') }}" placeholder="Ex.: Encomenda ou aluguel" required autocomplete="off">
        </div>

        <div class="campo">
            <label for="f-valor">Valor (R$)</label>
            <input type="text" id="f-valor" name="amount_brl" value="{{ old('amount_brl') }}" inputmode="decimal" placeholder="0,00" required autocomplete="off">
        </div>

        <div class="campo">
            <label for="f-data">Data</label>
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
            <label for="f-cat">Categoria</label>
            <select id="f-cat" name="category">
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
        </div>

        <div class="campo">
            <span style="display:block;font-weight:600;font-size:13px;margin-bottom:7px;color:var(--ink);">Tipo</span>
            <div class="tipo-seg" role="group" aria-label="Tipo do lançamento">
                <button type="button" :aria-pressed="tipo === 'entrou' ? 'true' : 'false'" @click="tipo = 'entrou'">Receita</button>
                <button type="button" :aria-pressed="tipo === 'saiu' ? 'true' : 'false'" @click="tipo = 'saiu'">Despesa</button>
            </div>
        </div>

        <button class="btn" type="submit">Adicionar</button>
    </form>

    <div class="card animar d2" style="padding: 8px 28px 22px;">
        <div class="linha" style="border-top:none;">
            <h2 style="font-size:22px;">{{ $monthName }} de {{ $year }}</h2>
            <div style="margin-left:auto; display:flex; gap:8px;">
                <a class="nav-mes-btn" href="{{ route('financial.index', ['business' => $business, 'year' => $prevYear, 'mes' => $prevMonth]) }}">← {{ $prevMonthName }}<span class="sr-only"> (mês anterior)</span></a>
                <a class="nav-mes-btn" href="{{ route('financial.index', ['business' => $business, 'year' => $nextYear, 'mes' => $nextMonth]) }}">{{ $nextMonthName }} →<span class="sr-only"> (próximo mês)</span></a>
            </div>
        </div>

        <div class="tabela" style="border:none; border-radius:0;">
            <table>
                <thead>
                    <tr>
                        <th>Lançamento</th>
                        <th>Categoria</th>
                        <th class="num">Valor</th>
                        <th class="num col-acao">Ação</th>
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
                            <td><span class="cat">{{ $entry['category'] }}</span></td>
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
                                        title: 'Remover lançamento?',
                                        message: 'Essa ação não pode ser desfeita.',
                                        confirmLabel: 'Remover',
                                        cancelLabel: 'Cancelar',
                                        danger: true,
                                        action: '{{ $entry['delete_url'] }}',
                                        method: 'DELETE',
                                        trigger: $el
                                    })"
                                >Remover</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="vazio">Sem lançamentos em {{ $monthLower }} ainda. Registre a primeira receita ou despesa acima.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="resumo-linha">
        O relatório mensal de receitas brutas é obrigatório até o dia 20 — baixe em
        <a href="{{ route('revenues.index', ['business' => $business, 'year' => $year]) }}">Faturamento</a>.
    </p>
</div>
@endsection
