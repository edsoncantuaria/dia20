<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #18181b;">
    <h1>Dia 20 — lembrete de prazo</h1>

    <p>Olá, {{ $business->user->name }}.</p>
    <p>Este é um lembrete sobre obrigações do MEI <strong>{{ $business->name }}</strong> (CNPJ {{ $business->maskedCnpj() }}).</p>

    <ul>
        @foreach ($items as $item)
            @php $obligation = $item['obligation']; $days = $item['days']; @endphp
            <li>
                <strong>{{ $obligation->kind->label() }}</strong>
                — competência {{ $obligation->competence }}
                — vence em {{ $obligation->dueDateLabel() }}
                @if ($days === 0)
                    (hoje)
                @elseif ($days === 1)
                    (em 1 dia)
                @else
                    (em {{ $days }} dias)
                @endif
                @if ($obligation->fallsOnNonBusinessDay)
                    <br>
                    Atenção: cai em dia sem expediente. Dia útil seguinte: {{ $obligation->nextBusinessDayLabel() }}.
                    Recomendação conservadora: pagar até o dia útil anterior e confirmar no PGMEI.
                @endif
            </li>
        @endforeach
    </ul>

    <p>O Dia 20 não substitui o PGMEI nem um contador. Confira sempre no portal oficial.</p>
</body>
</html>
