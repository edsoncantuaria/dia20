<?php

return [
    // Tentativas por minuto em login, registro e recuperação de senha.
    // Só a suíte Playwright sobe o servidor com DIA20_RATE_LIMIT alto.
    'rate_limit_per_minute' => (int) env('DIA20_RATE_LIMIT', 5),

    // Consulta pública de CNPJ (dados da Receita Federal). Sobrescreva para apontar a um espelho.
    'cnpj_api_url' => env('DIA20_CNPJ_API_URL', 'https://brasilapi.com.br/api/cnpj/v1'),
];
