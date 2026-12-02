<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Visitante sem token numa rota da API: não redireciona para lugar nenhum.
        // Por padrão, o middleware de autenticação calcula route('login') ANTES de o
        // erro virar resposta; esta API não tem essa rota, então um fetch sem o
        // cabeçalho Accept recebia 500 (Route [login] not defined) em vez de 401.
        // Com null, o erro segue para o shouldRenderJsonWhen abaixo e sai como JSON.
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('api/*') ? null : route('login'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Toda rota da API responde erro em JSON, com ou sem o cabeçalho Accept.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (HttpException $e, Request $request) {
            // Todo 404 da API sai igual, venha de um id inexistente (route model binding)
            // ou da Policy (denyAsNotFound). Assim, um id alheio é indistinguível
            // de um id que não existe.
            if ($request->is('api/*') && $e->getStatusCode() === 404) {
                return response()->json(['message' => 'Not Found.'], 404);
            }
        });
    })->create();
