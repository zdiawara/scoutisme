<?php

namespace App\Http\Resources;

use App\Models\Sanction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SanctionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'personne_id' => $this->personne_id,
            'type' => $this->type,
            'type_label' => Sanction::TYPES[$this->type] ?? $this->type,
            'motif' => $this->motif,
            'date_sanction' => $this->date_sanction?->format('Y-m-d'),
            'date_fin' => $this->date_fin?->format('Y-m-d'),
            'observations' => $this->observations,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
