@extends('layouts.app', ['title' => 'Sua conta'])

@section('content')
@php
    use App\Domain\Obligations\MeiReference;

    $guideLabel = $business ? MeiReference::formatBrl(MeiReference::dasAmountCents($business->activity)) : null;
    $openedFormatted = $business
        ? $business->opened_at->format('j').' de '.strtolower(MeiReference::monthName((int) $business->opened_at->format('n'))).' de '.$business->opened_at->format('Y')
        : null;
@endphp

<div class="wrap">
    <section class="pagina animar">
        <p class="eyebrow">Conta · {{ $user->email }}</p>
        <h1>Sua conta</h1>
        <p class="lead">Os dados do negócio, como você quer ser lembrado e o que fazer com os seus dados.</p>
    </section>

    @if ($business)
        <div class="bloco card animar d1" x-data="{ editando: false }">
            <h2>O negócio</h2>
            <p class="sub">Usado para montar o calendário do ano e o valor da guia.</p>

            <div class="kv"><span class="k">Nome fantasia</span><span class="v">{{ $business->name }}</span></div>
            <div class="kv"><span class="k">CNPJ</span><span class="v mono">{{ $business->maskedCnpj() }}</span></div>
            <div class="kv"><span class="k">Atividade</span><span class="v">{{ MeiReference::activityLabel($business->activity) }}</span></div>
            <div class="kv"><span class="k">Guia do DAS em 2026</span><span class="v mono">{{ $guideLabel }} por mês</span></div>
            <div class="kv"><span class="k">Abertura do MEI</span><span class="v">{{ $openedFormatted }}</span></div>
            <div class="kv"><span class="k">E-mail</span><span class="v mono">{{ $user->email }}</span></div>
            <div class="kv"><span class="k">Plano</span><span class="v">Gratuito</span></div>

            <div class="dados-acoes">
                <button class="btn-mini" type="button" @click="editando = !editando" x-text="editando ? 'Fechar edição' : 'Editar dados do negócio'"></button>
                <a class="btn-mini" href="{{ route('documents.index', $business) }}">Ver documentos →</a>
            </div>

            <form x-show="editando" x-cloak method="POST" action="{{ route('businesses.update', $business) }}" style="margin-top:20px; padding-top:18px; border-top:1px solid var(--line);">
                @csrf
                @method('PUT')
                <div class="duas-col">
                    <div class="campo">
                        <label for="biz_name">Nome do negócio</label>
                        <input id="biz_name" name="name" type="text" value="{{ old('name', $business->name) }}" required maxlength="255">
                    </div>
                    <div class="campo">
                        <label for="biz_opened_at">Data de abertura</label>
                        <input id="biz_opened_at" name="opened_at" type="date" value="{{ old('opened_at', $business->opened_at->format('Y-m-d')) }}" required>
                    </div>
                </div>
                <div class="campo">
                    <label for="biz_activity">Atividade</label>
                    <select id="biz_activity" name="activity" required>
                        <option value="comercio_industria" @selected(old('activity', $business->activity) === 'comercio_industria')>Comércio ou indústria</option>
                        <option value="servicos" @selected(old('activity', $business->activity) === 'servicos')>Serviços</option>
                        <option value="ambos" @selected(old('activity', $business->activity) === 'ambos')>Comércio e serviços</option>
                    </select>
                </div>
                <button class="btn" type="submit">Salvar dados do negócio</button>
            </form>
        </div>

        @if ($preferences)
            <div class="bloco card animar d1">
                <h2>Lembretes</h2>
                <p class="sub">Por e-mail, sempre antes do vencimento. Desligue o que não quiser.</p>

                <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="remind_3d" value="{{ $preferences->remind_3d ? '0' : '1' }}">
                    <div class="lembrete">
                        <div>
                            <div class="o-que">3 dias antes do DAS</div>
                            <div class="quando">Um aviso por mês, no dia 17</div>
                        </div>
                        <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_3d ? 'true' : 'false' }}" aria-label="Lembrete 3 dias antes do DAS"></button>
                    </div>
                </form>

                <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="remind_on_day" value="{{ $preferences->remind_on_day ? '0' : '1' }}">
                    <div class="lembrete">
                        <div>
                            <div class="o-que">No dia do vencimento do DAS</div>
                            <div class="quando">Dia 20, ou o dia útil para onde ele foi</div>
                        </div>
                        <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_on_day ? 'true' : 'false' }}" aria-label="Lembrete no dia do vencimento"></button>
                    </div>
                </form>

                <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="remind_7d" value="{{ $preferences->remind_7d ? '0' : '1' }}">
                    <div class="lembrete">
                        <div>
                            <div class="o-que">7 dias antes do DAS <span class="muted">(opcional)</span></div>
                            <div class="quando">Um aviso por mês, no dia 13</div>
                        </div>
                        <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_7d ? 'true' : 'false' }}" aria-label="Lembrete 7 dias antes do DAS"></button>
                    </div>
                </form>

                <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="remind_dasn" value="{{ $preferences->remind_dasn ? '0' : '1' }}">
                    <div class="lembrete">
                        <div>
                            <div class="o-que">Lembretes da DASN</div>
                            <div class="quando">
                                3 dias antes e no prazo oficial (31 de maio)
                                <x-info-popover label="Confirmar o prazo da DASN">
                                    {{ MeiReference::dasnConfirmPopover() }}
                                </x-info-popover>
                            </div>
                        </div>
                        <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_dasn ? 'true' : 'false' }}" aria-label="Lembretes da DASN"></button>
                    </div>
                </form>

                <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="has_employee" value="{{ $preferences->has_employee ? '0' : '1' }}">
                    <div class="lembrete">
                        <div>
                            <div class="o-que">Tenho empregado</div>
                            <div class="quando">Liga também o lembrete do eSocial, todo dia 7</div>
                        </div>
                        <button class="interruptor" type="submit" id="tem-empregado" aria-pressed="{{ $preferences->has_employee ? 'true' : 'false' }}" aria-label="Tenho empregado"></button>
                    </div>
                </form>

                @if ($preferences->has_employee)
                    <form method="POST" action="{{ route('preferences.update', $business) }}" style="margin:0;">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="remind_esocial" value="{{ $preferences->remind_esocial ? '0' : '1' }}">
                        <div class="lembrete" id="linha-esocial">
                            <div>
                                <div class="o-que">eSocial — dia 7</div>
                                <div class="quando">Folha do empregado, todo dia 7 do mês</div>
                            </div>
                            <button class="interruptor" type="submit" aria-pressed="{{ $preferences->remind_esocial ? 'true' : 'false' }}" aria-label="Lembrete do eSocial dia 7"></button>
                        </div>
                    </form>
                @endif
            </div>
        @endif
    @endif

    <div class="bloco card animar d2" x-data="{ alterarSenha: {{ $errors->has('current_password') || $errors->has('password') ? 'true' : 'false' }} }">
        <h2>Seus dados</h2>
        <p class="sub">Leve tudo com você quando quiser.</p>

        <div class="dados-acoes">
            @if ($business)
                <a class="btn-mini" href="{{ route('export.ics', ['business' => $business, 'year' => $currentYear]) }}">Exportar prazos (.ics)</a>
                <a class="btn-mini" href="{{ route('export.csv', ['business' => $business, 'year' => $currentYear]) }}">Exportar prazos (CSV)</a>
            @endif
            <a class="btn-mini" href="{{ route('account.export') }}">Exportar dados (JSON)</a>
            <button class="btn-mini" type="button" @click="alterarSenha = !alterarSenha" x-text="alterarSenha ? 'Fechar senha' : 'Alterar senha'"></button>
        </div>

        <form x-show="alterarSenha" x-cloak method="POST" action="{{ route('account.password') }}" style="margin-top:20px; padding-top:18px; border-top:1px solid var(--line); max-width:440px;">
            @csrf
            @method('PUT')
            <div class="campo">
                <label for="current_password">Senha atual</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
                @error('current_password') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="campo">
                <label for="new_password">Nova senha</label>
                <input id="new_password" name="password" type="password" required autocomplete="new-password">
                <p class="field-hint">Mínimo de 10 caracteres.</p>
                @error('password') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="campo">
                <label for="new_password_confirmation">Confirmar nova senha</label>
                <input id="new_password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>
            <button class="btn" type="submit">Salvar nova senha</button>
        </form>
    </div>

    <div class="bloco card perigo animar d2" x-data="{ etapa: {{ $errors->has('password') ? 1 : 0 }} }">
        <h2>Excluir a conta</h2>
        <p class="sub">Apaga tudo — não dá para desfazer.</p>

        <button x-show="etapa === 0" class="btn-mini btn-perigo" type="button" @click="etapa = 1">Excluir minha conta</button>

        <form x-show="etapa === 1" x-cloak method="POST" action="{{ route('account.destroy') }}" style="max-width:420px; margin-top:14px;">
            @csrf
            @method('DELETE')
            <div class="campo">
                <label for="delete_password">Confirme sua senha para excluir a conta</label>
                <input id="delete_password" name="password" type="password" required autocomplete="current-password" placeholder="Sua senha atual">
            </div>
            <div class="dados-acoes" style="margin-top:10px;">
                <button class="btn" type="submit">Tem certeza? Excluir definitivamente</button>
                <button class="btn-mini" type="button" @click="etapa = 0">Cancelar</button>
            </div>
        </form>
    </div>
</div>
@endsection
