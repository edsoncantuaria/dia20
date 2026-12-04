@extends('layouts.app')

@section('content')
@php
    $monthNames = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];
    $band = $summary['band'];
    $bandClass = match($band) {
        \App\Domain\Revenue\RevenueBand::Ok => 'stamp-open',
        \App\Domain\Revenue\RevenueBand::Atencao => 'stamp-soon',
        \App\Domain\Revenue\RevenueBand::ExcessoTolerado => 'stamp-overdue',
        \App\Domain\Revenue\RevenueBand::Desenquadramento => 'stamp-overdue',
    };
    $pct = $summary['percentage'];
    $pctLabel = number_format(min($pct, 999), 1, ',', '.');
    $barPct = min(100, max(0, $summary['percentage_capped']));
@endphp

<div class="page-header">
    <div>
        <p class="page-kicker">Faturamento</p>
        <h1 class="page-title">Faturamento de {{ $year }}</h1>
        <p class="page-subtitle">{{ $business->name }} <span class="muted">·</span> <span class="mono" style="font-size:0.875em;">{{ $business->maskedCnpj() }}</span></p>
    </div>
    <div class="page-actions no-print">
        <a class="btn btn-secondary btn-sm" href="{{ route('revenues.index', ['business' => $business, 'year' => $year - 1]) }}" aria-label="Ano anterior, {{ $year - 1 }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
            <span>{{ $year - 1 }}</span>
        </a>
        <a class="btn btn-secondary btn-sm" href="{{ route('revenues.index', ['business' => $business, 'year' => $year + 1]) }}" aria-label="Próximo ano, {{ $year + 1 }}">
            <span>{{ $year + 1 }}</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><polyline points="9 6 15 12 9 18"/></svg>
        </a>
        <a class="btn btn-secondary btn-sm" href="{{ route('revenues.csv', ['business' => $business, 'year' => $year]) }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/></svg>
            <span>Exportar CSV</span>
        </a>
    </div>
</div>

<div class="card card-pad" style="margin-bottom:1.5rem;">
    <div style="display:flex;justify-content:space-between;gap:1rem;align-items:flex-start;flex-wrap:wrap;margin-bottom:1rem;">
        <div>
            <p class="page-kicker">Receita bruta no ano</p>
            <p class="mono" style="font-size:2rem;line-height:1.1;font-weight:500;color:var(--color-ink);margin-top:0.25rem;">R$ {{ number_format($summary['total'] / 100, 2, ',', '.') }}</p>
            <p class="muted" style="margin-top:0.5rem;font-size:0.875rem;">
                Limite do ano: <span class="mono">R$ {{ number_format($summary['limit'] / 100, 2, ',', '.') }}</span>
                @if ($summary['is_proportional'])
                    <span class="muted">(proporcional ao mês de abertura)</span>
                @endif
            </p>
        </div>
        <div style="text-align:right;">
            <span class="stamp {{ $bandClass }}">{{ $band->label() }}</span>
            <p class="muted" style="margin-top:0.75rem;font-size:0.8125rem;">
                @if ($summary['remaining'] > 0)
                    Faltam <span class="mono">R$ {{ number_format($summary['remaining'] / 100, 2, ',', '.') }}</span> para o limite
                @elseif ($summary['total'] <= $summary['limit'])
                    Limite atingido
                @else
                    Acima do limite em <span class="mono">R$ {{ number_format(($summary['total'] - $summary['limit']) / 100, 2, ',', '.') }}</span>
                @endif
            </p>
        </div>
    </div>

    <div>
        <div style="display:flex;justify-content:space-between;gap:1rem;font-size:0.75rem;color:var(--color-slate-meta);margin-bottom:0.35rem;">
            <span class="mono">0%</span>
            <span class="mono">{{ $pctLabel }}% do limite</span>
            <span class="mono">100%</span>
        </div>
        <div role="progressbar" aria-valuenow="{{ (int) round(min($pct, 999)) }}" aria-valuemin="0" aria-valuemax="100" aria-label="Faturamento acumulado em relação ao limite anual do MEI" style="height:10px;background:var(--color-paper-deep,#f0eeea);border:1px solid var(--color-hairline);border-radius:4px;overflow:hidden;">
            <div style="height:100%;width:{{ $barPct }}%;background:{{ $band === \App\Domain\Revenue\RevenueBand::Ok ? 'var(--color-ink)' : ($band === \App\Domain\Revenue\RevenueBand::Atencao ? '#B45309' : '#C2410C') }};transition:width 0.2s ease;"></div>
        </div>
        <p style="margin-top:0.75rem;font-size:0.875rem;color:var(--color-ink-muted);line-height:1.6;">{{ $band->message() }}</p>
    </div>

    <p class="muted" style="margin-top:1rem;font-size:0.75rem;line-height:1.6;border-top:1px solid var(--color-hairline);padding-top:0.75rem;">
        O Dia 20 mostra esses valores para acompanhamento. Não calcula imposto sobre o excesso nem orienta decisão contábil. Em caso de dúvida, confira no <a href="https://www8.receita.fazenda.gov.br/SimplesNacional/" target="_blank" rel="noopener noreferrer" style="text-decoration:underline;">Portal do Simples Nacional</a> e com seu contador.
    </p>
</div>

@if ($summary['has_revenues'])
<div class="card card-pad" style="margin-bottom:1.5rem;">
    <p class="page-kicker">DASN-SIMEI</p>
    <h2 class="section-title" style="margin-bottom:0.25rem;">Valor para a DASN-SIMEI (declaração até 31/05 do ano seguinte)</h2>
    <p class="section-sub" style="margin-bottom:1rem;">Total da receita bruta do ano-calendário {{ $year }}, separado por tipo de atividade.</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;">
        <div style="border:1px solid var(--color-hairline);border-radius:8px;padding:1rem;">
            <p class="muted" style="font-size:0.75rem;text-transform:uppercase;letter-spacing:0.04em;">Total do ano</p>
            <p class="mono" style="font-size:1.25rem;margin-top:0.25rem;">R$ {{ number_format($summary['total'] / 100, 2, ',', '.') }}</p>
        </div>
        <div style="border:1px solid var(--color-hairline);border-radius:8px;padding:1rem;">
            <p class="muted" style="font-size:0.75rem;text-transform:uppercase;letter-spacing:0.04em;">Comércio / indústria</p>
            <p class="mono" style="font-size:1.25rem;margin-top:0.25rem;">R$ {{ number_format($summary['commerce_total'] / 100, 2, ',', '.') }}</p>
        </div>
        <div style="border:1px solid var(--color-hairline);border-radius:8px;padding:1rem;">
            <p class="muted" style="font-size:0.75rem;text-transform:uppercase;letter-spacing:0.04em;">Prestação de serviços</p>
            <p class="mono" style="font-size:1.25rem;margin-top:0.25rem;">R$ {{ number_format($summary['services_total'] / 100, 2, ',', '.') }}</p>
        </div>
    </div>
</div>
@endif

<div class="card" style="margin-bottom:1.5rem;">
    <div class="ledger-head">
        <div>
            <h2 class="section-title">Relatório mensal das receitas brutas</h2>
            <p class="section-sub">Receitas do ano agrupadas por mês, no formato do relatório mensal.</p>
        </div>
    </div>

    @if (count($summary['months']) === 0)
        <div class="empty-state" style="padding:2.5rem 1rem;">
            <p class="empty-title">Nenhuma receita registrada em {{ $year }}</p>
            <p class="empty-text">As receitas que você registrar aparecerão aqui, com o total por mês e por tipo de atividade.</p>
        </div>
    @else
        <div class="ledger">
            <div class="ledger-table-wrap">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th scope="col">Mês</th>
                            <th scope="col">Comércio/indústria com nota</th>
                            <th scope="col">Comércio/indústria sem nota</th>
                            <th scope="col">Serviços com nota</th>
                            <th scope="col">Serviços sem nota</th>
                            <th scope="col">Total do mês</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($summary['months'] as $month)
                        <tr>
                            <td>{{ $month['label'] }}</td>
                            <td class="mono">R$ {{ number_format($month['commerce_with'] / 100, 2, ',', '.') }}</td>
                            <td class="mono">R$ {{ number_format($month['commerce_without'] / 100, 2, ',', '.') }}</td>
                            <td class="mono">R$ {{ number_format($month['services_with'] / 100, 2, ',', '.') }}</td>
                            <td class="mono">R$ {{ number_format($month['services_without'] / 100, 2, ',', '.') }}</td>
                            <td class="mono"><strong>R$ {{ number_format($month['total'] / 100, 2, ',', '.') }}</strong></td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th scope="row">Total do ano</th>
                            <td class="mono">R$ {{ number_format($summary['commerce_with'] / 100, 2, ',', '.') }}</td>
                            <td class="mono">R$ {{ number_format($summary['commerce_without'] / 100, 2, ',', '.') }}</td>
                            <td class="mono">R$ {{ number_format($summary['services_with'] / 100, 2, ',', '.') }}</td>
                            <td class="mono">R$ {{ number_format($summary['services_without'] / 100, 2, ',', '.') }}</td>
                            <td class="mono"><strong>R$ {{ number_format($summary['total'] / 100, 2, ',', '.') }}</strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="ledger-cards">
                @foreach ($summary['months'] as $month)
                    <article class="ledger-card">
                        <div class="ledger-card-top">
                            <p class="ledger-kind">{{ $month['label'] }}</p>
                            <p class="mono" style="font-size:0.875rem;"><strong>R$ {{ number_format($month['total'] / 100, 2, ',', '.') }}</strong></p>
                        </div>
                        <dl class="ledger-dl">
                            <div><dt>Comércio/indústria com nota</dt><dd class="mono">R$ {{ number_format($month['commerce_with'] / 100, 2, ',', '.') }}</dd></div>
                            <div><dt>Comércio/indústria sem nota</dt><dd class="mono">R$ {{ number_format($month['commerce_without'] / 100, 2, ',', '.') }}</dd></div>
                            <div><dt>Serviços com nota</dt><dd class="mono">R$ {{ number_format($month['services_with'] / 100, 2, ',', '.') }}</dd></div>
                            <div><dt>Serviços sem nota</dt><dd class="mono">R$ {{ number_format($month['services_without'] / 100, 2, ',', '.') }}</dd></div>
                        </dl>
                    </article>
                @endforeach
            </div>
        </div>
    @endif
</div>

<div class="card card-pad" style="margin-bottom:1.5rem;">
    <h2 class="section-title" style="margin-bottom:0.25rem;">Nova receita</h2>
    <p class="section-sub" style="margin-bottom:1.25rem;">Registre a receita bruta recebida. O Dia 20 soma os valores para acompanhar o limite anual do MEI.</p>

    <form method="POST" action="{{ route('revenues.store', ['business' => $business]) }}" novalidate x-data="revenueForm(@js(old('amount_brl', '')))">
        @csrf
        <input type="hidden" name="amount_cents" :value="amountCents">

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;">
            <div class="field" style="margin-top:0;">
                <label for="received_on">Data do recebimento <span aria-hidden="true">*</span></label>
                <input id="received_on" name="received_on" type="date" value="{{ old('received_on', now('America/Sao_Paulo')->format('Y-m-d')) }}" required>
                @error('received_on') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field" style="margin-top:0;">
                <label for="amount_brl">Valor recebido <span aria-hidden="true">*</span></label>
                <input id="amount_brl" name="amount_brl" type="text" inputmode="numeric" autocomplete="off" placeholder="R$ 0,00" x-model="amountDisplay" @input="onAmountInput($event)" required>
                @error('amount_cents') <p class="field-error">{{ $message }}</p> @enderror
                @error('amount_brl') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field" style="margin-top:0;">
                <label for="activity">Atividade <span aria-hidden="true">*</span></label>
                <select id="activity" name="activity" required>
                    <option value="">Selecione</option>
                    <option value="comercio_industria" @selected(old('activity') === 'comercio_industria')>Comércio / indústria</option>
                    <option value="servicos" @selected(old('activity') === 'servicos')>Serviços</option>
                </select>
                @error('activity') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field" style="margin-top:0;">
                <label for="invoice">Documento fiscal <span aria-hidden="true">*</span></label>
                <select id="invoice" name="invoice" required>
                    <option value="">Selecione</option>
                    <option value="com_nota" @selected(old('invoice') === 'com_nota')>Com nota</option>
                    <option value="sem_nota" @selected(old('invoice') === 'sem_nota')>Sem nota</option>
                </select>
                @error('invoice') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field" style="margin-top:0;">
                <label for="invoice_number">Número da nota (opcional)</label>
                <input id="invoice_number" name="invoice_number" type="text" value="{{ old('invoice_number') }}" maxlength="40" autocomplete="off">
                @error('invoice_number') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field" style="margin-top:0;">
                <label for="customer_document">CPF ou CNPJ do cliente (opcional)</label>
                <input id="customer_document" name="customer_document" type="text" value="{{ old('customer_document') }}" maxlength="18" inputmode="numeric" autocomplete="off" placeholder="Somente números">
                @error('customer_document') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="field">
            <label for="note">Observação (opcional)</label>
            <textarea id="note" name="note" rows="2" maxlength="255" placeholder="Ex.: venda no balcão">{{ old('note') }}</textarea>
            @error('note') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div style="margin-top:1rem;display:flex;gap:0.75rem;align-items:center;flex-wrap:wrap;">
            <button type="submit" class="btn">Registrar receita</button>
            <p class="muted" style="font-size:0.8125rem;">Os campos com * são obrigatórios.</p>
        </div>
    </form>
</div>

<div class="card card-pad" style="margin-bottom:1.5rem;">
    <h2 class="section-title" style="margin-bottom:0.25rem;">Nota fiscal</h2>
    <p class="section-sub" style="margin-bottom:0.75rem;">O Dia 20 não emite nota fiscal. Para emitir NFS-e, use o emissor oficial do governo.</p>
    <a class="btn btn-secondary btn-sm" href="https://www.nfse.gov.br/EmissorNacional" target="_blank" rel="noopener noreferrer">
        <span>Emitir NFS-e no Emissor Nacional (gov.br)</span>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true" style="margin-left:0.25rem;"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
    </a>
</div>

<div class="card">
    <div class="ledger-head">
        <div>
            <h2 class="section-title">Receitas registradas</h2>
            <p class="section-sub">Lançamentos do ano de {{ $year }}.</p>
        </div>
        <p class="mono muted" style="font-size:0.75rem;letter-spacing:0.04em;">{{ $revenues->count() }} {{ $revenues->count() === 1 ? 'item' : 'itens' }}</p>
    </div>

    @if ($revenues->isEmpty())
        <div class="empty-state" style="padding:2rem 1rem;">
            <p class="empty-title">Nada registrado ainda</p>
            <p class="empty-text">Use o formulário acima para lançar a primeira receita.</p>
        </div>
    @else
        <div class="ledger">
            <div class="ledger-table-wrap">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th scope="col">Data</th>
                            <th scope="col">Valor</th>
                            <th scope="col">Atividade</th>
                            <th scope="col">Nota</th>
                            <th scope="col">Cliente</th>
                            <th scope="col">Observação</th>
                            <th scope="col" class="no-print">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($revenues as $revenue)
                            <tr>
                                <td class="mono">{{ $revenue->received_on->format('d/m/Y') }}</td>
                                <td class="mono">R$ {{ number_format($revenue->amount_cents / 100, 2, ',', '.') }}</td>
                                <td>{{ $revenue->activity->label() }}</td>
                                <td>
                                    {{ $revenue->invoice->label() }}
                                    @if ($revenue->invoice_number)
                                        <span class="muted mono" style="font-size:0.75rem;">#{{ $revenue->invoice_number }}</span>
                                    @endif
                                </td>
                                <td class="mono">{{ $revenue->customer_document ?: '—' }}</td>
                                <td>{{ $revenue->note ?: '—' }}</td>
                                <td class="no-print">
                                    <button type="button"
                                        class="btn btn-secondary btn-sm"
                                        @click="$dispatch('dia20-confirm', {
                                            title: 'Remover receita',
                                            message: 'A receita de R$ {{ number_format($revenue->amount_cents / 100, 2, ',', '.') }} em {{ $revenue->received_on->format('d/m/Y') }} será removida. Essa ação não pode ser desfeita.',
                                            confirmLabel: 'Remover receita',
                                            cancelLabel: 'Cancelar',
                                            danger: true,
                                            action: '{{ route('revenues.destroy', ['business' => $business, 'revenue' => $revenue]) }}',
                                            method: 'DELETE',
                                            fields: {},
                                            trigger: $el
                                        })">
                                        Remover
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="ledger-cards">
                @foreach ($revenues as $revenue)
                    <article class="ledger-card">
                        <div class="ledger-card-top">
                            <div>
                                <p class="ledger-kind mono">R$ {{ number_format($revenue->amount_cents / 100, 2, ',', '.') }}</p>
                                <p class="mono muted" style="font-size:0.75rem;margin-top:0.125rem;">{{ $revenue->received_on->format('d/m/Y') }}</p>
                            </div>
                            <span class="stamp stamp-open">{{ $revenue->activity === \App\Domain\Revenue\RevenueActivity::Servicos ? 'Serviços' : 'Comércio' }}</span>
                        </div>
                        <dl class="ledger-dl">
                            <div><dt>Atividade</dt><dd>{{ $revenue->activity->label() }}</dd></div>
                            <div><dt>Documento</dt><dd>{{ $revenue->invoice->label() }}@if($revenue->invoice_number) <span class="mono">#{{ $revenue->invoice_number }}</span>@endif</dd></div>
                            @if ($revenue->customer_document)
                                <div><dt>Cliente</dt><dd class="mono">{{ $revenue->customer_document }}</dd></div>
                            @endif
                            @if ($revenue->note)
                                <div class="ledger-dl-full"><dt>Observação</dt><dd>{{ $revenue->note }}</dd></div>
                            @endif
                        </dl>
                        <div class="ledger-card-actions no-print">
                            <button type="button"
                                class="btn btn-secondary btn-sm"
                                @click="$dispatch('dia20-confirm', {
                                    title: 'Remover receita',
                                    message: 'A receita de R$ {{ number_format($revenue->amount_cents / 100, 2, ',', '.') }} em {{ $revenue->received_on->format('d/m/Y') }} será removida. Essa ação não pode ser desfeita.',
                                    confirmLabel: 'Remover receita',
                                    cancelLabel: 'Cancelar',
                                    danger: true,
                                    action: '{{ route('revenues.destroy', ['business' => $business, 'revenue' => $revenue]) }}',
                                    method: 'DELETE',
                                    fields: {},
                                    trigger: $el
                                })">
                                Remover
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
