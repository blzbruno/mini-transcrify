<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TranscriptionResource extends JsonResource
{
    // Só sai no JSON o que está listado aqui. O campo "path" (caminho interno
    // do arquivo no servidor) fica de fora de propósito: o cliente não precisa
    // dele, e expor estrutura interna é um risco de segurança.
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
        ];
    }
}