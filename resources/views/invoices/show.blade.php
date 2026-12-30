@extends('layouts.app', ['title' => 'NFS-e '.($document->number ?: __('em revisar'))])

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
            <a href="{{ route('invoices.index', $business) }}">{{ __('Notas fiscais') }}</a> ·
            {{ $document->layout === 'nacional' ? 'NFS-e Nacional' : ($document->layout === 'abrasf' ? __('ABRASF municipal') : __('XML enviado')) }}
        </p>
        <h1>NFS-e {{ $document->number ?: __('sem número') }}
            @if ($document->isOrganizada())
                <span class="selo st-pago"><span class="ponto"></span>{{ __('Organizada') }}</span>
            @else
                <span class="selo st-vencendo"><span class="ponto"></span>{{ __('Revisar') }}</span>
            @endif
        </h1>
        <p class="lead">
            {{ $document->service_description ?: __('Detalhe do XML organizado.') }}
            <x-info-popover :label="__('Origem dos dados')">
                {{ __('Dados extraídos do XML enviado (:file). A nota oficial continua sendo a do portal emissor; este registro alimenta o faturamento do mês.', ['file' => $document->original_filename]) }}
            </x-info-popover>
        </p>
    </section>

    @if (! $document->isOrganizada() && $document->parse_error)
        <div class="alert alert-erro" role="alert" style="margin-bottom:20px;">
            <strong>{{ __('XML em revisar.') }}</strong> {{ $document->parse_error }}
        </div>
    @endif

    <section class="card animar d1">
        <div class="ficha-nota">
            <div class="linha" style="border-top:none;">
                <span class="rot">{{ __('Competência') }}</span>
                <span class="val mono">{{ $document->competence_on?->format('m/Y') ?? '—' }}</span>
            </div>
            <div class="linha" style="border-top:none;">
                <span class="rot">{{ __('Emissão') }}</span>
                <span class="val mono">{{ $document->issued_on?->format('d/m/Y') ?? '—' }}</span>
            </div>
            <div class="linha">
                <span class="rot">{{ __('Tomador') }}</span>
                <span class="val">{{ $document->taker_name ?: '—' }}</span>
            </div>
            <div class="linha">
                <span class="rot">{{ __('Documento do tomador') }}</span>
                <span class="val mono">{{ $document->takerDocumentFormatted() ?? '—' }}</span>
            </div>
            <div class="linha">
                <span class="rot">{{ __('Prestador') }}</span>
                <span class="val">{{ $document->provider_name ?: '—' }}</span>
            </div>
            <div class="linha">
                <span class="rot">{{ __('Documento do prestador') }}</span>
                <span class="val mono">{{ $document->providerDocumentFormatted() ?? '—' }}</span>
            </div>
            <div class="linha">
                <span class="rot">{{ __('Código do serviço') }}</span>
                <span class="val mono">{{ $document->service_code ?: '—' }}</span>
            </div>
            <div class="linha">
                <span class="rot">{{ __('Município') }}</span>
                <span class="val">{{ $document->municipality ?: '—' }}</span>
            </div>
            <div class="linha">
                <span class="rot">{{ __('Valor do serviço') }}</span>
                <span class="val mono">{{ $brl($document->amount_cents) }}</span>
            </div>
            <div class="linha">
                <span class="rot">{{ __('ISS') }}</span>
                <span class="val mono">{{ $brl($document->iss_cents) }}</span>
            </div>
            <div class="linha">
                <span class="rot">{{ __('Valor líquido') }}</span>
                <span class="val mono">{{ $brl($document->net_cents) }}</span>
            </div>
            <div class="linha">
                <span class="rot">{{ __('Código de verificação') }}</span>
                <span class="val mono">{{ $document->verification_code ?: '—' }}</span>
            </div>
        </div>

        <div class="acoes-nota">
            <a class="btn btn-sec" href="{{ route('invoices.documents.xml', ['business' => $business, 'document' => $document]) }}">{{ __('Baixar XML') }}</a>
            <button type="button" class="btn btn-sec"
                @click="$dispatch('dia20-confirm', {
                    title: @js(__('Remover registro?')),
                    message: @js($document->revenue_created ? __('O XML organizado e o lançamento de faturamento criado a partir dele serão removidos.') : __('O XML organizado será removido. Lançamentos manuais de faturamento não são alterados.')),
                    confirmLabel: @js(__('Remover')),
                    cancelLabel: @js(__('Cancelar')),
                    danger: true,
                    action: '{{ route('invoices.documents.destroy', ['business' => $business, 'document' => $document]) }}',
                    method: 'DELETE',
                    trigger: $el
                })">{{ __('Remover registro') }}</button>
        </div>
    </section>

    @if (! $document->isOrganizada())
        <section class="secao animar d2">
            <h2>{{ __('Completar e organizar') }}</h2>
            <p class="sub">{{ __('Dados que o XML não trouxe, preenchidos à mão a partir da nota emitida.') }}</p>
            <form class="card form-completar" method="POST"
                  action="{{ route('invoices.documents.complete', ['business' => $business, 'document' => $document]) }}">
                @csrf
                @method('PUT')
                <div class="campo">
                    <label for="c-numero">{{ __('Número da nota') }}</label>
                    <input type="text" id="c-numero" name="number" value="{{ old('number', $document->number) }}" autocomplete="off">
                </div>
                <div class="campo">
                    <label for="c-competencia">{{ __('Competência') }}</label>
                    <input type="date" id="c-competencia" name="competence_on" required
                           value="{{ old('competence_on', $document->competence_on?->toDateString() ?? $document->issued_on?->toDateString()) }}">
                </div>
                <div class="campo">
                    <label for="c-tomador">{{ __('Tomador') }}</label>
                    <input type="text" id="c-tomador" name="taker_name" value="{{ old('taker_name', $document->taker_name) }}" autocomplete="off">
                </div>
                <div class="campo">
                    <label for="c-documento">{{ __('CNPJ/CPF do tomador') }}</label>
                    <input type="text" id="c-documento" name="taker_document" inputmode="numeric"
                           value="{{ old('taker_document', $document->takerDocumentFormatted()) }}" autocomplete="off">
                </div>
                <div class="campo campo-largo">
                    <label for="c-servico">{{ __('Descrição do serviço') }}</label>
                    <input type="text" id="c-servico" name="service_description"
                           value="{{ old('service_description', $document->service_description) }}" autocomplete="off">
                </div>
                <div class="campo">
                    <label for="c-valor">{{ __('Valor do serviço (R$)') }}</label>
                    <input type="text" id="c-valor" name="amount" inputmode="decimal" required
                           value="{{ old('amount', $amountInput) }}" placeholder="0,00" autocomplete="off">
                </div>
                <div class="campo">
                    <label for="c-iss">{{ __('ISS (R$)') }}</label>
                    <input type="text" id="c-iss" name="iss" inputmode="decimal"
                           value="{{ old('iss', $issInput) }}" placeholder="0,00" autocomplete="off">
                </div>
                <div class="campo-largo">
                    <button class="btn" type="submit">{{ __('Organizar nota') }}</button>
                </div>
            </form>
        </section>
    @endif
</div>
@endsection
