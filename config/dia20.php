<?php

return [
    // Tentativas por minuto em login, registro e recuperação de senha.
    // Só a suíte Playwright sobe o servidor com DIA20_RATE_LIMIT alto.
    'rate_limit_per_minute' => (int) env('DIA20_RATE_LIMIT', 5),
];
