<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'nome'          => $this->user?->name,
            'email'         => $this->user?->email,
            'crm'           => $this->crm,
            'especialidade' => $this->whenLoaded('especialidade', fn () => [
                'id'   => $this->especialidade->id,
                'nome' => $this->especialidade->nome,
            ]),
            'created_at'    => $this->created_at?->toISOString(),
        ];
    }
}
