@extends('layouts.app', ['title' => 'NFS-e '.($document->number ?: 'em revisar')])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;

    $brl = fn (?int $cents): string => $cents !== null ? MeiReference::formatBrl($cents) : '—';
    $amountInput = $document->amount_cents !== null
        ? number_format($document->amount_cents / 100, 2, ',', '.') : '';
    $issInput = $document->iss_cents !== null
        ? number_format($document->iss_cents / 100, 2, ',', '.') : '';
@endphp

<div class="wrap">
    <section class="pagina animar">
        <p class="eyebrow">
            <a href="{{ route('invoices.index', $business) }}">Notas fiscais</a> ·
            {{ $document->layout === 'nacional' ? 'NFS-e Nacional' : ($document->layout === 'abrasf' ? 'ABRASF municipal' : 'XML enviado') }}
        </p>
        <h1>NFS-e {{ $document->number ?: 'sem número' }}
            @if ($document->isOrganizada())
                <span class="selo st-pago"><span class="ponto"></span>Organizada</span>
            @else
                <span class="selo st-vencendo"><span class="ponto"></span>Revisar</span>
            @endif
        </h1>
        <p class="lead">
            {{ $document->service_description ?: 'Detalhe do XML organizado.' }}
            <x-info-popover label="Origem dos dados">
                Dados extraídos do XML enviado ({{ $document->original_filename }}). A nota oficial continua sendo a do portal emissor; este registro alimenta o faturamento do mês.
            </x-info-popover>
        </p>
    </section>

    @if (! $document->isOrganizada() && $document->parse_error)
        <div class="alert alert-erro" role="alert" style="margin-bottom:20px;">
            <strong>XML em revisar.</strong> {{ $document->parse_error }}
        </div>
    @endif

    <section class="card animar d1">
        <div class="ficha-nota">
            <div class="linha" style="border-top:none;">
                <span class="rot">Competência</span>
                <span class="val mono">{{ $document->competence_on?->format('m/Y') ?? '—' }}</span>
            </div>
            <div class="linha" style="border-top:none;">
                <span class="rot">Emissão</span>
                <span class="val mono">{{ $document->issued_on?->format('d/m/Y') ?? '—' }}</span>
            </div>
            <div class="linha">
                <span class="rot">Tomador</span>
                <span class="val">{{ $document->taker_name ?: '—' }}</span>
            </div>
            <div class="linha">
                <span class="rot">Documento do tomador</span>
                <span class="val mono">{{ $document->takerDocumentFormatted() ?? '—' }}</span>
            </div>
            <div class="linha">
                <span class="rot">Prestador</span>
                <span class="val">{{ $document->provider_name ?: '—' }}</span>
            </div>
            <div class="linha">
                <span class="rot">Documento do prestador</span>
                <span class="val mono">{{ $document->providerDocumentFormatted() ?? '—' }}</span>
            </div>
            <div class="linha">
                <span class="rot">Código do serviço</span>
                <span class="val mono">{{ $document->service_code ?: '—' }}</span>
            </div>
            <div class="linha">
                <span class="rot">Município</span>
                <span class="val">{{ $document->municipality ?: '—' }}</span>
            </div>
            <div class="linha">
                <span class="rot">Valor do serviço</span>
                <span class="val mono">{{ $brl($document->amount_cents) }}</span>
            </div>
            <div class="linha">
                <span class="rot">ISS</span>
                <span class="val mono">{{ $brl($document->iss_cents) }}</span>
            </div>
            <div class="linha">
                <span class="rot">Valor líquido</span>
                <span class="val mono">{{ $brl($document->net_cents) }}</span>
            </div>
            <div class="linha">
                <span class="rot">Código de verificação</span>
                <span class="val mono">{{ $document->verification_code ?: '—' }}</span>
            </div>
        </div>

        <div class="acoes-nota">
            <a class="btn btn-sec" href="{{ route('invoices.documents.xml', ['business' => $business, 'document' => $document]) }}">Baixar XML</a>
            <button type="button" class="btn btn-sec"
                @click="$dispatch('dia20-confirm', {
                    title: 'Remover registro?',
                    message: '{{ $document->revenue_created ? 'O XML organizado e o lançamento de faturamento criado a partir dele serão removidos.' : 'O XML organizado será removido. Lançamentos manuais de faturamento não são alterados.' }}',
                    confirmLabel: 'Remover',
                    cancelLabel: 'Cancelar',
                    danger: true,
                    action: '{{ route('invoices.documents.destroy', ['business' => $business, 'document' => $document]) }}',
                    method: 'DELETE',
                    trigger: $el
                })">Remover registro</button>
        </div>
    </section>

    @if (! $document->isOrganizada())
        <section class="secao animar d2">
            <h2>Completar e organizar</h2>
            <p class="sub">Dados que o XML não trouxe, preenchidos à mão a partir da nota emitida.</p>
            <form class="card form-completar" method="POST"
                  action="{{ route('invoices.documents.complete', ['business' => $business, 'document' => $document]) }}">
                @csrf
                @method('PUT')
                <div class="campo">
                    <label for="c-numero">Número da nota</label>
                    <input type="text" id="c-numero" name="number" value="{{ old('number', $document->number) }}" autocomplete="off">
                </div>
                <div class="campo">
                    <label for="c-competencia">Competência</label>
                    <input type="date" id="c-competencia" name="competence_on" required
                           value="{{ old('competence_on', $document->competence_on?->toDateString() ?? $document->issued_on?->toDateString()) }}">
                </div>
                <div class="campo">
                    <label for="c-tomador">Tomador</label>
                    <input type="text" id="c-tomador" name="taker_name" value="{{ old('taker_name', $document->taker_name) }}" autocomplete="off">
                </div>
                <div class="campo">
                    <label for="c-documento">CNPJ/CPF do tomador</label>
                    <input type="text" id="c-documento" name="taker_document" inputmode="numeric"
                           value="{{ old('taker_document', $document->takerDocumentFormatted()) }}" autocomplete="off">
                </div>
                <div class="campo campo-largo">
                    <label for="c-servico">Descrição do serviço</label>
                    <input type="text" id="c-servico" name="service_description"
                           value="{{ old('service_description', $document->service_description) }}" autocomplete="off">
                </div>
                <div class="campo">
                    <label for="c-valor">Valor do serviço (R$)</label>
                    <input type="text" id="c-valor" name="amount" inputmode="decimal" required
                           value="{{ old('amount', $amountInput) }}" placeholder="0,00" autocomplete="off">
                </div>
                <div class="campo">
                    <label for="c-iss">ISS (R$)</label>
                    <input type="text" id="c-iss" name="iss" inputmode="decimal"
                           value="{{ old('iss', $issInput) }}" placeholder="0,00" autocomplete="off">
                </div>
                <div class="campo-largo">
                    <button class="btn" type="submit">Organizar nota</button>
                </div>
            </form>
        </section>
    @endif
</div>
@endsection
