<?php

// CORS: o React roda em http://localhost:5173 e a API em http://localhost:8080.
// São origens diferentes, e o NAVEGADOR bloqueia a chamada se a API não
// autorizar aquela origem. O curl não tem essa regra, por isso nunca apareceu.
return [
    // Só as rotas da API participam do CORS.
    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    // Só o endereço do front. Nunca '*' numa API com dados de usuário:
    // qualquer site poderia chamar a API pelo navegador de quem estiver logado.
    'allowed_origins' => [env('FRONTEND_URL', 'http://localhost:5173')],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    // Por padrão o JavaScript não lê cabeçalhos da resposta. Estes dois permitem
    // ao front mostrar "tente de novo em 40 segundos" quando bater no limite.
    'exposed_headers' => ['Retry-After', 'X-RateLimit-Remaining'],

    'max_age' => 0,

    // false: a autenticação é por token no cabeçalho Authorization, não por cookie.
    'supports_credentials' => false,
];
