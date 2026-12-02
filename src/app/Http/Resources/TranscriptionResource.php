<?php

namespace App\Http\Resources;

use App\Models\Transcription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * O JsonResource repassa ao model qualquer propriedade que ele não tenha
 * ($this->id vira $this->resource->id). O @mixin conta isso ao PHPStan;
 * sem ele, cada campo abaixo seria acusado de "propriedade inexistente".
 *
 * @mixin Transcription
 */
class TranscriptionResource extends JsonResource
{
    // Só sai no JSON o que está listado aqui. O campo "path" (caminho interno
    // do arquivo no servidor) fica de fora de propósito: o cliente não precisa
    // dele, e expor estrutura interna é um risco de segurança.
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'original_filename' => $this->original_filename,
            'status' => $this->status,              // o enum vira "pending" no JSON
            'duration_seconds' => $this->duration_seconds,
            'text' => $this->text,
            'error' => $this->error,
            'created_at' => $this->created_at,
            // can() CONSULTA a Policy e devolve true ou false, sem interromper nada.
            // O front usa para mostrar ou esconder o botão de excluir; quem decide
            // de verdade continua sendo o Gate::authorize no destroy.
            'can_delete' => $request->user()?->can('delete', $this->resource) ?? false,
        ];
    }
}
