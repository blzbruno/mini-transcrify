<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        // validate() barra a requisição com erro 422 e a lista de problemas
        // se algo estiver errado. O código abaixo só roda com dados válidos.
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        // A senha é gravada com hash automaticamente: o model User já vem
        // com o cast 'password' => 'hashed'. Nunca guarde senha em texto puro.
        $user = User::create($data);

        // plainTextToken é o token legível, mostrado uma única vez.
        // No banco fica só o hash dele, como acontece com senha.
        $token = $user->createToken('api')->plainTextToken;

        return response()->json(['user' => $user, 'token' => $token], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        // Mesma mensagem para "e-mail não existe" e "senha errada".
        // Mensagens diferentes revelariam a um atacante quais e-mails estão cadastrados.
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Credenciais inválidas.'],
            ]);
        }

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('api')->plainTextToken,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        // Apaga só o token usado nesta requisição. Os outros dispositivos
        // do usuário continuam logados.
        $request->user()->currentAccessToken()->delete();

        return response()->json(status: 204);
    }
}
