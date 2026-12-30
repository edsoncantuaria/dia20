@extends('layouts.app', ['title' => __('Sua conta')])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;

    $guideLabel = $business ? MeiReference::formatBrl(MeiReference::dasAmountCents($business->activity)) : null;
    $openedFormatted = $business ? MeiReference::formatLongDate($business->opened_at) : null;
@endphp

<div class="wrap">
    <section class="pagina animar">
        <p class="eyebrow">{{ __('Conta') }} · {{ $user->email }}</p>
        <h1>{{ __('Sua conta') }}</h1>
        <p class="lead">{{ __('Os dados do negócio, como você quer ser lembrado e o que fazer com os seus dados.') }}</p>
    </section>

    @if ($business)
        <div id="dados" class="bloco card animar d1" x-data="{ editando: false }">
            <h2>{{ __('O negócio') }}</h2>
            <p class="sub">{{ __('Usado para montar o calendário do ano e o valor da guia.') }}</p>

            <div class="kv"><span class="k">{{ __('Nome fantasia') }}</span><span class="v">{{ $business->name }}</span></div>
            <div class="kv"><span class="k">{{ __('CNPJ') }}</span><span class="v mono">{{ $business->maskedCnpj() }}</span></div>
            <div class="kv"><span class="k">{{ __('Atividade') }}</span><span class="v">{{ MeiReference::activityLabel($business->activity) }}</span></div>
            <div class="kv"><span class="k">{{ __('Guia do DAS em :year', ['year' => MeiReference::DAS_REFERENCE_YEAR]) }}</span><span class="v mono">{{ __(':value por mês', ['value' => $guideLabel]) }}</span></div>
            <div class="kv"><span class="k">{{ __('Abertura do MEI') }}</span><span class="v">{{ $openedFormatted }}</span></div>
            <div class="kv"><span class="k">{{ __('E-mail') }}</span><span class="v mono">{{ $user->email }}</span></div>

            <div class="dados-acoes">
                <button class="btn-mini" type="button" @click="editando = !editando" x-text="editando ? @js(__('Fechar edição')) : @js(__('Editar dados do negócio'))"></button>
                <a class="btn-mini" href="{{ route('documents.index', $business) }}">{{ __('Ver documentos →') }}</a>
            </div>

            <form x-show="editando" x-cloak method="POST" action="{{ route('businesses.update', $business) }}" style="margin-top:20px; padding-top:18px; border-top:1px solid var(--line);">
                @csrf
                @method('PUT')
                <div class="duas-col">
                    <div class="campo">
                        <label for="biz_name">{{ __('Nome do negócio') }}</label>
                        <input id="biz_name" name="name" type="text" value="{{ old('name', $business->name) }}" required maxlength="255">
                    </div>
                    <div class="campo">
                        <label for="biz_opened_at">{{ __('Data de abertura') }}</label>
                        <input id="biz_opened_at" name="opened_at" type="date" value="{{ old('opened_at', $business->opened_at->format('Y-m-d')) }}" required>
                    </div>
                </div>
                <div class="campo">
                    <label for="biz_activity">{{ __('Atividade') }}</label>
                    <x-combobox id="biz_activity" name="activity" :label="__('Atividade')" :value="old('activity', $business->activity)" :options="['comercio_industria' => __('Comércio ou indústria'), 'servicos' => __('Serviços'), 'ambos' => __('Comércio e serviços')]" required />
                </div>
                <button class="btn" type="submit">{{ __('Salvar dados do negócio') }}</button>
            </form>
        </div>

        @if ($preferences)
            <div class="bloco card animar d1">
                <h2>{{ __('Lembretes') }}</h2>
                <p class="sub">{{ __('Por e-mail, sempre antes do vencimento. Desligue o que não quiser.') }}</p>

                <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="remind_3d" value="{{ $preferences->remind_3d ? '0' : '1' }}">
                    <div class="lembrete">
                        <div>
                            <div class="o-que">{{ __('3 dias antes do DAS') }}</div>
                            <div class="quando">{{ __('Um aviso por mês, no dia 17') }}</div>
                        </div>
                        <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_3d ? 'true' : 'false' }}" aria-label="{{ __('Lembrete 3 dias antes do DAS') }}"></button>
                    </div>
                </form>

                <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="remind_on_day" value="{{ $preferences->remind_on_day ? '0' : '1' }}">
                    <div class="lembrete">
                        <div>
                            <div class="o-que">{{ __('No dia do vencimento do DAS') }}</div>
                            <div class="quando">{{ __('Dia 20, ou o dia útil para onde ele foi') }}</div>
                        </div>
                        <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_on_day ? 'true' : 'false' }}" aria-label="{{ __('Lembrete no dia do vencimento') }}"></button>
                    </div>
                </form>

                <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="remind_7d" value="{{ $preferences->remind_7d ? '0' : '1' }}">
                    <div class="lembrete">
                        <div>
                            <div class="o-que">{{ __('7 dias antes do DAS') }} <span class="muted">{{ __('(opcional)') }}</span></div>
                            <div class="quando">{{ __('Um aviso por mês, no dia 13') }}</div>
                        </div>
                        <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_7d ? 'true' : 'false' }}" aria-label="{{ __('Lembrete 7 dias antes do DAS') }}"></button>
                    </div>
                </form>

                <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="remind_dasn" value="{{ $preferences->remind_dasn ? '0' : '1' }}">
                    <div class="lembrete">
                        <div>
                            <div class="o-que">{{ __('Lembretes da DASN') }}</div>
                            <div class="quando">
                                {{ __('3 dias antes e no prazo oficial (31 de maio)') }}
                                <x-info-popover :label="__('Confirmar o prazo da DASN')">
                                    {{ MeiReference::dasnConfirmPopover() }}
                                </x-info-popover>
                            </div>
                        </div>
                        <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_dasn ? 'true' : 'false' }}" aria-label="{{ __('Lembretes da DASN') }}"></button>
                    </div>
                </form>

                <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="has_employee" value="{{ $preferences->has_employee ? '0' : '1' }}">
                    <div class="lembrete">
                        <div>
                            <div class="o-que">{{ __('Empregado contratado') }}</div>
                            <div class="quando">{{ __('Liga também o lembrete do eSocial, todo dia 7') }}</div>
                        </div>
                        <button class="interruptor" type="submit" id="tem-empregado" aria-pressed="{{ $preferences->has_employee ? 'true' : 'false' }}" aria-label="{{ __('Empregado contratado') }}"></button>
                    </div>
                </form>

                @if ($preferences->has_employee)
                    <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="remind_esocial" value="{{ $preferences->remind_esocial ? '0' : '1' }}">
                        <div class="lembrete" id="linha-esocial">
                            <div>
                                <div class="o-que">{{ __('eSocial — dia 7') }}</div>
                                <div class="quando">{{ __('Folha do empregado, todo dia 7 do mês') }}</div>
                            </div>
                            <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_esocial ? 'true' : 'false' }}" aria-label="{{ __('Lembrete do eSocial dia 7') }}"></button>
                        </div>
                    </form>
                @endif
            </div>
        @endif
    @else
        <div id="dados" class="bloco card animar d1">
            <h2>{{ __('Dados da conta') }}</h2>
            <div class="kv"><span class="k">{{ __('Nome') }}</span><span class="v">{{ $user->name }}</span></div>
            <div class="kv"><span class="k">{{ __('E-mail') }}</span><span class="v mono">{{ $user->email }}</span></div>
            <div class="dados-acoes"><a class="btn-mini" href="{{ route('onboarding') }}">{{ __('Cadastrar seu MEI') }}</a></div>
        </div>
    @endif

    <div id="senha" class="bloco card animar d2" x-data="{ alterarSenha: {{ $errors->has('current_password') || $errors->has('password') ? 'true' : 'false' }} || location.hash === '#senha' }" @hashchange.window="if (location.hash === '#senha') alterarSenha = true">
        <h2>{{ __('Seus dados') }}</h2>
        <p class="sub">{{ __('Leve tudo com você quando quiser.') }}</p>

        <div class="dados-acoes">
            @if ($business)
                <a class="btn-mini" href="{{ route('export.ics', ['business' => $business, 'year' => $currentYear]) }}">{{ __('Exportar prazos (.ics)') }}</a>
                <a class="btn-mini" href="{{ route('export.csv', ['business' => $business, 'year' => $currentYear]) }}">{{ __('Exportar prazos (CSV)') }}</a>
            @endif
            <a class="btn-mini" href="{{ route('account.export') }}">{{ __('Exportar dados (JSON)') }}</a>
            <button class="btn-mini" type="button" @click="alterarSenha = !alterarSenha" x-text="alterarSenha ? @js(__('Fechar senha')) : @js(__('Alterar senha'))"></button>
        </div>

        <form x-show="alterarSenha" x-cloak method="POST" action="{{ route('account.password') }}" style="margin-top:20px; padding-top:18px; border-top:1px solid var(--line); max-width:440px;">
            @csrf
            @method('PUT')
            <div class="campo">
                <label for="current_password">{{ __('Senha atual') }}</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
                @error('current_password') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="campo">
                <label for="new_password">{{ __('Nova senha') }}</label>
                <input id="new_password" name="password" type="password" required autocomplete="new-password">
                <p class="field-hint">{{ __('Mínimo de 10 caracteres.') }}</p>
                @error('password') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="campo">
                <label for="new_password_confirmation">{{ __('Confirmar nova senha') }}</label>
                <input id="new_password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>
            <button class="btn" type="submit">{{ __('Salvar nova senha') }}</button>
        </form>
    </div>

    <div id="excluir" class="bloco card perigo animar d2" x-data="{ etapa: {{ $errors->has('password') ? 1 : 0 }} }">
        <h2>{{ __('Excluir a conta') }}</h2>
        <p class="sub">{{ __('Apaga tudo — não dá para desfazer.') }}</p>

        <button x-show="etapa === 0" class="btn-mini btn-perigo" type="button" @click="etapa = 1">{{ __('Excluir conta') }}</button>

        <form x-show="etapa === 1" x-cloak method="POST" action="{{ route('account.destroy') }}" style="max-width:420px; margin-top:14px;">
            @csrf
            @method('DELETE')
            <div class="campo">
                <label for="delete_password">{{ __('Confirme sua senha para excluir a conta') }}</label>
                <input id="delete_password" name="password" type="password" required autocomplete="current-password" placeholder="{{ __('Sua senha atual') }}">
            </div>
            <div class="dados-acoes" style="margin-top:10px;">
                <button class="btn" type="submit">{{ __('Tem certeza? Excluir definitivamente') }}</button>
                <button class="btn-mini" type="button" @click="etapa = 0">{{ __('Cancelar') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
