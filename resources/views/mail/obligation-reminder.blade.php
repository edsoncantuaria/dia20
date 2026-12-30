<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: sans-serif; color: #18181b;">
    <h1>{{ __('Dia 20 — lembrete de prazo') }}</h1>

    <p>{{ __('Olá, :name.', ['name' => $business->user->name]) }}</p>
    <p>{!! __('Lembrete sobre obrigações do MEI <strong>:business</strong> (CNPJ :cnpj).', ['business' => e($business->name), 'cnpj' => e($business->maskedCnpj())]) !!}</p>

    <ul>
        @foreach ($items as $item)
            @php $obligation = $item['obligation']; $days = $item['days']; @endphp
            <li>
                <strong>{{ $obligation->kind->label() }}</strong>
                — {{ __('competência :competence', ['competence' => $obligation->competence]) }}
                — {{ __('vence em :date', ['date' => $obligation->dueDateLabel()]) }}
                @if ($days === 0)
                    ({{ __('hoje') }})
                @elseif ($days === 1)
                    ({{ __('em 1 dia') }})
                @else
                    ({{ __('em :days dias', ['days' => $days]) }})
                @endif
                @if ($obligation->fallsOnNonBusinessDay)
                    <br>
                    {{ __('Atenção: cai em dia sem expediente. Dia útil seguinte: :date.', ['date' => $obligation->nextBusinessDayLabel()]) }}
                    {{ __('Recomendação conservadora: pagar até o dia útil anterior e confirmar no PGMEI.') }}
                @endif
            </li>
        @endforeach
    </ul>

    <p>{{ __('O Dia 20 não substitui o PGMEI nem um contador. Confira sempre no portal oficial.') }}</p>
</body>
</html>
