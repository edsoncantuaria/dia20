@extends('layouts.app')

@section('content')
<div class="page-header">
    <div>
        <p class="page-kicker">Conta</p>
        <h1 class="page-title">Sua conta</h1>
        <p class="page-subtitle">Dados de acesso, exportação e exclusão.</p>
    </div>
</div>

<div class="account-grid">
    <section class="card card-pad" aria-labelledby="dados-conta">
        <h2 id="dados-conta" class="section-title" style="margin-bottom:1rem;">Seus dados</h2>
        <dl class="data-list">
            <div class="data-list-row">
                <dt>Nome</dt>
                <dd>{{ $user->name }}</dd>
            </div>
            <div class="data-list-row">
                <dt>E-mail</dt>
                <dd class="mono" style="font-size:0.875rem;">{{ $user->email }}</dd>
            </div>
        </dl>
        <div style="margin-top:1.25rem;padding-top:1rem;border-top:1px solid var(--color-hairline);">
            <a class="btn btn-secondary btn-sm" href="{{ route('account.export') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Exportar meus dados (JSON)</span>
            </a>
        </div>
    </section>

    <section class="card card-pad" aria-labelledby="alterar-senha">
        <h2 id="alterar-senha" class="section-title" style="margin-bottom:0.25rem;">Alterar senha</h2>
        <p class="section-sub" style="margin-bottom:1.25rem;">Use uma senha com pelo menos 10 caracteres.</p>

        <form method="POST" action="{{ route('account.password') }}" novalidate>
            @csrf
            @method('PUT')

            <div class="field">
                <label for="current_password">Senha atual</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
                @error('current_password') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="password">Nova senha</label>
                <input id="password" name="password" type="password" required autocomplete="new-password">
                <p class="field-hint">Mínimo de 10 caracteres.</p>
                @error('password') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Confirmar nova senha</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>

            <div style="margin-top:1.25rem;">
                <button type="submit" class="btn">Atualizar senha</button>
            </div>
        </form>
    </section>

    <section class="card card-pad danger-zone" aria-labelledby="apagar-conta">
        <h2 id="apagar-conta" class="section-title" style="margin-bottom:0.25rem;color:var(--color-terracotta);">Apagar conta</h2>
        <p class="section-sub" style="margin-bottom:1rem;">Essa ação é permanente.</p>
        <p style="font-size:0.9375rem;line-height:1.625rem;color:var(--color-ink-muted);max-width:560px;">
            Ao apagar sua conta, seus dados, MEIs cadastrados, pagamentos e preferências de lembrete serão removidos permanentemente. Essa ação não pode ser desfeita.
        </p>

        <div style="margin-top:1.25rem;" x-data="{ open: false, returnFocus: null, openDialog() { this.returnFocus = $event.currentTarget; this.open = true; $nextTick(() => { $refs.deleteDialog.showModal(); $refs.deletePassword.focus(); }); }, closeDialog() { $refs.deleteDialog.close(); this.open = false; if (this.returnFocus) this.returnFocus.focus(); } }" @keydown.escape.window="if(open) closeDialog()">
            <button type="button" class="btn btn-danger" @click="openDialog()">
                Apagar minha conta
            </button>

            <dialog x-ref="deleteDialog" class="modal-backdrop" aria-labelledby="delete-account-title" @cancel.prevent="closeDialog()" @click="if($event.target === $refs.deleteDialog) closeDialog()">
                <div class="modal-panel">
                    <button type="button" class="btn-ghost modal-close" @click="closeDialog()" aria-label="Fechar">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                    <p class="mono" style="font-size:0.75rem;letter-spacing:0.06em;text-transform:uppercase;color:var(--color-terracotta);margin-bottom:0.5rem;">Ação permanente</p>
                    <h2 id="delete-account-title" class="modal-title">Apagar conta definitivamente</h2>
                    <div class="modal-body">
                        <p>Isso vai apagar permanentemente sua conta e todos os dados do Dia 20: MEIs, pagamentos, preferências e histórico de lembretes.</p>
                        <p>Essa ação não pode ser desfeita.</p>
                    </div>

                    <form method="POST" action="{{ route('account.destroy') }}" style="margin-top:1.25rem;">
                        @csrf
                        @method('DELETE')
                        <div class="field">
                            <label for="delete_password">Digite sua senha para confirmar</label>
                            <input id="delete_password" x-ref="deletePassword" name="password" type="password" required autocomplete="current-password">
                            @error('password') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="modal-actions">
                            <button type="button" class="btn btn-secondary" @click="closeDialog()">Cancelar</button>
                            <button type="submit" class="btn btn-danger-solid">Apagar conta definitivamente</button>
                        </div>
                    </form>
                </div>
            </dialog>
        </div>
    </section>
</div>
@endsection
