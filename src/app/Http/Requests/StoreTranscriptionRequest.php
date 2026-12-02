<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTranscriptionRequest extends FormRequest
{
    // O arquivo gerado vem com "return false", o que faz toda requisição
    // responder 403. Aqui a rota já exige login pelo middleware, então liberamos.
    public function authorize(): bool
    {
        return true;
    }

    // Tirar a validação do controller deixa a regra em um lugar só,
    // reutilizável e testável sozinha.
    //
    // O @return diz o que há DENTRO do array (exigência do nível 6 do PHPStan):
    // chave = nome do campo, valor = lista de regras.
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            // file: tem que ser um upload de verdade, não um texto.
            // mimes: confere o CONTEÚDO do arquivo, não só a extensão,
            //        então renomear virus.exe para musica.mp3 não passa.
            // max: tamanho em kilobytes (25600 KB = 25 MB).
            'audio' => ['required', 'file', 'mimes:mp3,wav,m4a,ogg', 'max:25600'],
        ];
    }
}
