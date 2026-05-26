<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Models\Client;

class ClientTop5Resource extends JsonResource
{
     /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_client'=>$this->client_id ?? null,
            'nom/societe'=>$this->nom?? null,
            'chiffre_affaire'=>$this->total_ca ?? null,
            'annee'=>$this->annee ?? null,
        ];
    }
}
