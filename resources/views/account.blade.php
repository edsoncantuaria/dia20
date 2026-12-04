@extends('layouts.app')

@section('content')
<h1>Conta</h1>

<div class="card" style="max-width:640px;">
    <h2>Seus dados</h2>
    <p><strong>Nome:</strong> {{ $user->name }}</p>
    <p><strong>E-mail:</strong> {{ $user->email }}</p>
    <p>
        <a class="btn btn-secondary" href="{{ route('account.export') }}">Exportar meus dados (JSON)</a>
    </p>
</div>

<div class="card" style="max-width:640px;">
    <h2>Alterar senha</h2>
    <form method="POST" action="{{ route('account.password') }}">
        @csrf
        @method('PUT')

        <label for="current_password">Senha atual</label>
        <input id="current_password" name="current_password" type="password" required autocomplete="current-password">

        <label for="password">Nova senha</label>
        <input id="password" name="password" type="password" required autocomplete="new-password">
        <p class="muted">Mínimo de 10 caracteres.</p>

        <label for="password_confirmation">Confirmar nova senha</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">

        <p style="margin-top:16px;">
            <button type="submit">Atualizar senha</button>
        </p>
    </form>
</div>

<div class="card" style="max-width:640px; border-color:#c2410c;">
    <h2 class="danger">Apagar conta</h2>
    <p>Ao apagar sua conta, seus dados, MEIs cadastrados, pagamentos e preferências serão removidos permanentemente. Essa ação não pode ser desfeita.</p>
    <button type="button" class="btn-secondary" id="open-delete-account" style="border-color:#c2410c;color:#c2410c;">Apagar minha conta</button>

    <dialog id="delete-account-dialog" aria-labelledby="delete-account-title">
        <form method="POST" action="{{ route('account.destroy') }}">
            @csrf
            @method('DELETE')
            <h3 id="delete-account-title">Confirmar exclusão da conta</h3>
            <p>Isso vai apagar permanentemente sua conta e todos os dados do Dia 20. Essa ação não pode ser desfeita.</p>
            <label for="delete_password">Digite sua senha para confirmar</label>
            <input id="delete_password" name="password" type="password" required autocomplete="current-password">
            <p style="margin-top:16px; display:flex; gap:8px;">
                <button type="submit" style="background:#c2410c;border-color:#c2410c;">Apagar conta definitivamente</button>
                <button type="button" class="btn-secondary" id="cancel-delete-account">Cancelar</button>
            </p>
        </form>
    </dialog>
</div>

@endsection
