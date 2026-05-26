<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Models\Client;

class VenteProduitMoisAnneeResource extends JsonResource
{
     public function toArray(Request $request): array
    {
        return[
            'id_produit' => $this->produit_id ?? null,
            'code_produit' => $this->code_produit ?? null,
            'description_produit' => $this->description ?? null,
            
            // Formatage des statistiques
            'total_ht' => $this->total_ht !== null ? round((float)$this->total_ht, 2) : null,
            'total_ttc' => $this->total_ttc !== null ? round((float)$this->total_ttc, 2) : null,
            'quantite_vendue' => $this->quantite_vendue !== null ? (int)$this->quantite_vendue : null,
        ];
    }
}