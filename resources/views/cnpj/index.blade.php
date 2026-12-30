@extends('layouts.app', ['title' => __('Consulta CNPJ')])

@section('content')
@php
    $situacao = $result['situacao'] ?? '';
    $abertura = ! empty($result['abertura'])
        ? \Carbon\CarbonImmutable::parse($result['abertura'])->format('d/m/Y')
        : '—';
    $simNao = fn ($value): string => $value === null ? '—' : ($value ? __('Sim') : __('Não'));
@endphp

<div class="wrap">
    <section class="pagina animar">
        <p class="eyebrow">{{ __('Consulta CNPJ · dados públicos') }}</p>
        <h1>{{ __('Cliente ou fornecedor, conferido.') }}</h1>
        <p class="lead">
            {{ __('Situação cadastral e CNAE de qualquer CNPJ.') }}
            <x-info-popover :label="__('Fonte e limites da consulta')">
                {{ __('Fonte: BrasilAPI, com dados públicos da Receita Federal e cache de 24 horas. Sem CPF, sem score de crédito e sem quadro societário. Se a fonte estiver fora do ar, a tela avisa e nenhum dado é inventado.') }}
            </x-info-popover>
        </p>
    </section>

    <form class="card upload-nota animar d1" method="POST" action="{{ route('cnpj.consultation.store', $business) }}"
          x-data="{ value: @js(old('cnpj', $consultedCnpj)) }">
        @csrf
        <div class="campo">
            <label for="consulta-cnpj">{{ __('CNPJ') }}</label>
            <input type="text" id="consulta-cnpj" name="cnpj" inputmode="numeric" autocomplete="off"
                   placeholder="00.000.000/0000-00" maxlength="18" required
                   x-model="value" @input="value = window.dia20Masks.cnpj(value)">
        </div>
        <button class="btn" type="submit">{{ __('Consultar CNPJ') }}</button>
    </form>

    @if ($result)
        <section class="card animar d2" aria-label="{{ __('Resultado da consulta') }}">
            <div class="linha" style="border-top:none;">
                <div>
                    <div class="o-que">{{ $result['razao_social'] ?: __('Razão social não informada') }}</div>
                    <div class="detalhe">{{ $result['nome_fantasia'] ?: $result['cnpj'] }}</div>
                </div>
                <div class="lado">
                    @if (mb_strtoupper($situacao) === 'ATIVA')
                        <span class="selo st-pago"><span class="ponto"></span>{{ $situacao }}</span>
                    @else
                        <span class="selo st-vencendo"><span class="ponto"></span>{{ $situacao ?: __('Situação não informada') }}</span>
                    @endif
                </div>
            </div>
            <div class="ficha-nota">
                <div class="linha">
                    <span class="rot">{{ __('CNPJ') }}</span>
                    <span class="val mono">{{ $result['cnpj'] }}</span>
                </div>
                <div class="linha">
                    <span class="rot">{{ __('Abertura') }}</span>
                    <span class="val mono">{{ $abertura }}</span>
                </div>
                <div class="linha">
                    <span class="rot">{{ __('CNAE principal') }}</span>
                    <span class="val">{{ trim($result['cnae_codigo'].' — '.$result['cnae_descricao'], ' —') ?: '—' }}</span>
                </div>
                <div class="linha">
                    <span class="rot">{{ __('Natureza jurídica') }}</span>
                    <span class="val">{{ $result['natureza_juridica'] ?: '—' }}</span>
                </div>
                <div class="linha">
                    <span class="rot">{{ __('Porte') }}</span>
                    <span class="val">{{ $result['porte'] ?: '—' }}</span>
                </div>
                <div class="linha">
                    <span class="rot">{{ __('MEI / Simples Nacional') }}</span>
                    <span class="val">{{ $simNao($result['mei']) }} / {{ $simNao($result['simples']) }}</span>
                </div>
                <div class="linha">
                    <span class="rot">{{ __('Município') }}</span>
                    <span class="val">{{ trim($result['municipio'].'/'.$result['uf'], '/') ?: '—' }}</span>
                </div>
                <div class="linha">
                    <span class="rot">{{ __('Logradouro') }}</span>
                    <span class="val">{{ $result['logradouro'] ?: '—' }}</span>
                </div>
            </div>

            @if (! empty($result['cnaes_secundarios']))
                <p class="resumo-linha">
                    {{ __('CNAEs secundários:') }}
                    @foreach ($result['cnaes_secundarios'] as $cnae)
                        <b>{{ $cnae['codigo'] }}</b> {{ $cnae['descricao'] }}@if (! $loop->last) · @endif
                    @endforeach
                </p>
            @endif
        </section>
    @endif

    <section class="secao animar d2">
        <h2>{{ __('Histórico da sessão') }}</h2>
        <p class="sub">{{ __('Consultas desta sessão, sem gravar no banco.') }}
            <x-info-popover :label="__('Privacidade do histórico')">
                {{ __('O histórico fica só na sessão do navegador e some ao sair da conta ou ao limpar abaixo.') }}
            </x-info-popover>
        </p>

        @if ($history === [])
            <div class="card"><div class="vazio">{{ __('Nenhuma consulta nesta sessão ainda.') }}</div></div>
        @else
            <div class="card" style="padding: 8px 28px 22px;">
                @foreach ($history as $entry)
                    <div class="linha" @if ($loop->first) style="border-top:none;" @endif>
                        <div>
                            <div class="o-que">{{ $entry['razao_social'] ?: $entry['cnpj'] }}</div>
                            <div class="detalhe mono">{{ $entry['cnpj'] }} · {{ $entry['situacao'] }} · {{ $entry['consulted_at'] }}</div>
                            @if (! empty($entry['cnae']))
                                <div class="detalhe">{{ __('CNAE :code', ['code' => $entry['cnae']]) }}</div>
                            @endif
                        </div>
                        <div class="lado">
                            <form method="POST" action="{{ route('cnpj.consultation.store', $business) }}" style="margin:0;">
                                @csrf
                                <input type="hidden" name="cnpj" value="{{ $entry['cnpj'] }}">
                                <button class="btn-mini" type="submit">{{ __('Consultar de novo') }}</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="acoes-nota">
                <form method="POST" action="{{ route('cnpj.consultation.clear', $business) }}" style="margin:0;">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sec" type="submit">{{ __('Limpar histórico') }}</button>
                </form>
            </div>
        @endif
    </section>
</div>
@endsection
