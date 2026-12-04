@extends('layouts.app')

@section('content')
<div class="card">
    <p class="muted">Para MEI</p>
    <h1>O Dia 20 não deixa o DAS passar.</h1>
    <p>O DAS-MEI vence todo dia 20. A DASN-SIMEI vai até 31 de maio. O Dia 20 mostra seus prazos, marca o que foi pago e avisa antes do vencimento.</p>
    <p>
        <a class="btn" href="{{ route('register') }}">Criar minha conta</a>
        <a class="btn btn-secondary" href="{{ route('login') }}">Entrar</a>
    </p>
</div>

<div class="card">
    <h2>O que o Dia 20 faz</h2>
    <ul>
        <li>Mostra os prazos do DAS-MEI e da DASN-SIMEI do seu MEI.</li>
        <li>Marca o dia 20 como data nominal e avisa quando cai em dia sem expediente.</li>
        <li>Permite marcar pagamento e desfazer.</li>
        <li>Envia lembretes por e-mail conforme sua preferência.</li>
        <li>Exporta calendário (.ics) e planilha (CSV).</li>
    </ul>
</div>

<div class="card">
    <h2>O que o Dia 20 não faz</h2>
    <ul>
        <li>Não calcula imposto.</li>
        <li>Não paga o DAS.</li>
        <li>Não integra com PGMEI ou Receita Federal.</li>
        <li>Não substitui o PGMEI nem um contador.</li>
    </ul>
</div>
@endsection
