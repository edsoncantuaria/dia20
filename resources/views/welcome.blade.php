@extends('layouts.app', ['title' => __('O próximo vencimento do MEI, sem susto')])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;
    use App\Domain\Revenue\RevenueLimit;

    $authBusiness = auth()->user()?->businesses()->first();
    $ctaHref = $authBusiness ? route('year.show', ['year' => $year]) : route('register');
    $ctaLabel = $authBusiness ? __('Abrir o ano :year', ['year' => $year]) : __('Criar conta grátis');
    $nextDue = MeiReference::formatShortDate($effectiveDue);
@endphp

<div class="landing">
    <section class="abertura wrap animar">
        <h1>{{ __('O dia 20 do MEI, numa folha só.') }}</h1>
        <p>{{ __('DAS, DASN e limite de faturamento no mesmo calendário, com lembrete antes de cada vencimento.') }}</p>
        <p class="proximo mono">
            {{ $daysUntil === 0
                ? __('Próximo DAS: :date — vence hoje.', ['date' => $nextDue])
                : ($daysUntil === 1
                    ? __('Próximo DAS: :date — falta 1 dia.', ['date' => $nextDue])
                    : __('Próximo DAS: :date — faltam :days dias.', ['date' => $nextDue, 'days' => $daysUntil])) }}
        </p>
        <a class="btn" href="{{ $ctaHref }}">{{ $ctaLabel }}</a>
    </section>

    <section class="regua-demo wrap" x-data="reguaDemo(@js($reguaMonths), @js($reguaIndex))">
        <h2>{{ __('A régua do ano de :year', ['year' => $year]) }}</h2>
        <p class="sub">{{ __('Cada mês tem o seu dia 20. Escolha um mês para ver a data real.') }}</p>
        <div class="regua-track">
            @foreach ($reguaMonths as $i => $m)
                <button
                    type="button"
                    class="regua-cel {{ $m['status'] === 'pago' ? 'pago-ej' : '' }}"
                    :aria-pressed="sel === {{ $i }} ? 'true' : 'false'"
                    @click="pick({{ $i }})"
                >{{ $m['curto'] }}</button>
            @endforeach
            <span class="regua-carro" :style="carro" aria-hidden="true"><span class="regua-selo20">20</span></span>
        </div>
        <div class="regua-det" aria-live="polite">
            <p class="det-mes" x-text="atual.nome"></p>
            <p class="det-datas">
                <span>{{ __('dia 20 cai') }} <b x-text="atual.cai"></b></span>
                <template x-if="atual.desloca">
                    <span> · {{ __('guia vence') }} <b class="avanca" x-text="atual.vence"></b></span>
                </template>
                <template x-if="!atual.desloca">
                    <span> · {{ __('vence no próprio dia') }}</span>
                </template>
            </p>
            <div class="det-selo">
                <span class="selo st-pago" x-show="atual.status === 'pago'"><span class="ponto" aria-hidden="true"></span>{{ __('Pago') }}</span>
                <span class="selo st-vencendo" x-show="atual.status === 'proximo'"><span class="ponto" aria-hidden="true"></span>{{ __('Próximo') }}</span>
                <span class="selo st-aberto" x-show="atual.status === 'aberto'"><span class="ponto" aria-hidden="true"></span>{{ __('Em aberto') }}</span>
                <span class="det-exemplo">{{ __('Exemplo') }}</span>
            </div>
        </div>
        <p class="regua-nota">{{ __('Situações de exemplo — a régua do ano real fica no app.') }}</p>
    </section>

    <section class="wrap">
        <h2 class="sr-only">{{ __('Três obrigações do MEI') }}</h2>
        <div class="obrigacoes">
            <div>
                <h3>{{ __('DAS mensal') }}</h3>
                <p class="valor mono">{{ __('dia 20') }}</p>
                <p>{{ __('Guia única de INSS, ISS e ICMS. Em dia sem expediente, o vencimento passa para o próximo dia útil.') }} {{ MeiReference::dasGuideSummary() }}</p>
            </div>
            <div>
                <h3>
                    {{ __('DASN anual') }}
                    <x-info-popover :label="__('Confirmar o prazo da DASN')">{{ MeiReference::dasnConfirmPopover() }}</x-info-popover>
                </h3>
                <p class="valor mono">{{ __('31 de maio') }}</p>
                <p>{{ __('Declaração do faturamento do ano anterior, somado a partir dos lançamentos registrados.') }}</p>
            </div>
            <div>
                <h3>{{ __('Limite de faturamento') }}</h3>
                <p class="valor mono">{{ MeiReference::formatBrl(RevenueLimit::ANNUAL_LIMIT_CENTS) }}</p>
                <p>{{ __('Teto anual do MEI, proporcional no ano de abertura. O aviso começa em 80%.') }}</p>
            </div>
        </div>
    </section>

    <section class="cta-final wrap">
        <h2>{{ __('O próximo dia 20 já tem data.') }}</h2>
        <a class="btn" href="{{ $ctaHref }}">{{ $ctaLabel }}</a>
    </section>
</div>
@endsection
