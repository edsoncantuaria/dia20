@extends('layouts.app', ['title' => 'Lembretes'])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;
@endphp

<div class="wrap">
    <section class="pagina animar">
        <p class="eyebrow">Lembretes · {{ $business->name }}</p>
        <h1>Lembretes por e-mail.</h1>
        <p class="lead">Escolha quando o Dia 20 avisa antes dos vencimentos.</p>
    </section>

    <div class="card animar d1">
        <form method="POST" action="{{ route('preferences.update', $business) }}">
            @csrf
            @method('PUT')

            <div class="lembrete">
                <div>
                    <div class="o-que">3 dias antes do DAS</div>
                    <div class="quando">Um aviso por mês, no dia 17</div>
                </div>
                <input type="hidden" name="remind_3d" value="0">
                <input type="checkbox" name="remind_3d" value="1" @checked($preferences->remind_3d) style="margin-left:auto; width:20px; height:20px; accent-color:var(--accent);" aria-label="Lembrete 3 dias antes do DAS">
            </div>

            <div class="lembrete">
                <div>
                    <div class="o-que">No dia do vencimento</div>
                    <div class="quando">Dia 20, ou o dia útil para onde ele foi</div>
                </div>
                <input type="hidden" name="remind_on_day" value="0">
                <input type="checkbox" name="remind_on_day" value="1" @checked($preferences->remind_on_day) style="margin-left:auto; width:20px; height:20px; accent-color:var(--accent);" aria-label="Lembrete no dia do vencimento">
            </div>

            <div class="lembrete">
                <div>
                    <div class="o-que">7 dias antes do DAS <span class="muted">(opcional)</span></div>
                    <div class="quando">Um aviso por mês, no dia 13</div>
                </div>
                <input type="hidden" name="remind_7d" value="0">
                <input type="checkbox" name="remind_7d" value="1" @checked($preferences->remind_7d) style="margin-left:auto; width:20px; height:20px; accent-color:var(--accent);" aria-label="Lembrete 7 dias antes do DAS">
            </div>

            <div class="lembrete">
                <div>
                    <div class="o-que">Lembretes da DASN</div>
                    <div class="quando">
                        Antes do prazo oficial de 31 de maio
                        <x-info-popover label="Confirmar o prazo da DASN">
                            {{ MeiReference::dasnConfirmPopover() }}
                        </x-info-popover>
                    </div>
                </div>
                <input type="hidden" name="remind_dasn" value="0">
                <input type="checkbox" name="remind_dasn" value="1" @checked($preferences->remind_dasn) style="margin-left:auto; width:20px; height:20px; accent-color:var(--accent);" aria-label="Lembretes da DASN">
            </div>

            <div class="lembrete">
                <div>
                    <div class="o-que">Empregado contratado (eSocial dia 7)</div>
                    <div class="quando">Ativa lembrete mensal da folha do empregado</div>
                </div>
                <input type="hidden" name="has_employee" value="0">
                <input type="checkbox" name="has_employee" value="1" @checked($preferences->has_employee) style="margin-left:auto; width:20px; height:20px; accent-color:var(--accent);" aria-label="Empregado contratado">
            </div>

            <div class="dados-acoes">
                <button class="btn" type="submit">Salvar preferências</button>
                <a class="btn-mini" href="{{ route('account.show') }}">Voltar para Conta</a>
            </div>
        </form>
    </div>
</div>
@endsection
