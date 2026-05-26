<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StatistiqueResource;
use Carbon\Carbon;
use App\Http\Resources\ClientTop5Resource;
use App\Http\Resources\VenteProduitMoisAnneeResource;
use App\Models\LigneDocument;
use App\Models\EnTeteDocument;
use App\Models\Produit;
use App\Models\Reglement;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;


class StatistiqueController extends Controller
{
    public function ventesParProduitGlobal(int $idProduit)
    {
        // On récupère l'utilisateur. Auth::user() détecte 
        // soit la session (Navigateur), soit le Token (Postman)
        $user = Auth::user();

        // Si l'utilisateur n'est pas connecté, Laravel devrait déjà avoir redirigé
        // via le middleware, mais on laisse une sécurité JSON au cas où.
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $societeId = $user->last_active_societe_id ?? $user->societe_id;

        $stats = LigneDocument::select(
                DB::raw('SUM(ligne_documents.prix_unitaire_ht * ligne_documents.quantite) as total_ht'),
                DB::raw('SUM(ligne_documents.prix_unitaire_ht * ligne_documents.quantite * (ligne_documents.taux_tva / 100)) as total_tva'),
                DB::raw('SUM(ligne_documents.total_ttc) as total_ttc'),
                DB::raw('SUM(ligne_documents.quantite) as total_quantite')
            )
            ->join('en_tete_documents', 'ligne_documents.document_id', '=', 'en_tete_documents.id')
            ->where('en_tete_documents.societe_id', $societeId)
            ->where('ligne_documents.produit_id', $idProduit)
            ->where('en_tete_documents.type_document', 'F')
            ->whereIn('en_tete_documents.statut', ['envoye', 'paye']) 
            ->first();

        $product = Produit::find($idProduit);

        if (!$stats || $stats->total_quantite === null) {
            $stats = (object) [
                'total_quantite' => 0, 'total_ht' => 0, 'total_tva' => 0, 'total_ttc' => 0,
            ];
        }

        $stats->id_produit = $idProduit;
        $stats->code_produit = $product?->code_produit;
        $stats->description_produit = $product?->description;

        return new StatistiqueResource($stats);
    }
    public function ventesParProduitEtMois(int $idProduit, string $mois, int $annee){

        $user = Auth::user();
        $societeId = $user->last_active_societe_id ?? $user->societe_id;
        $date=Carbon::createFromDate($annee,$mois,null,null);
        $ventesProduitMois=LigneDocument::selectRaw('SUM(ligne_documents.total_ttc) as total_ttc, SUM(prix_unitaire_ht*quantite) as total_ht, SUM(quantite) as quantite_vendue,produit_id,produits.description,produits.code_produit')
                                    ->join('produits','produit_id','=','produits.id')
                                    ->join('en_tete_documents','en_tete_documents.id','=','ligne_documents.document_id')
                                    ->whereHas('document',function($query) use ($societeId)
                                        {
                                            $query->where ('societe_id',$societeId)
            
                                            ->where('en_tete_documents.type_document','F')
                                            ->whereIn('en_tete_documents.statut',['envoye','paye']);
                                        
                                        })
                                    ->whereBetween('date_document',[$date->copy()->firstOfMonth(),$date->copy()->lastOfMonth()])
                                    ->where('produit_id',$idProduit)
                                    ->groupBy('produit_id','produits.description','produits.code_produit')
                                    
                                    ->first();
        // Si aucun résultat
        if (!$ventesProduitMois) {
            return response()->json([
                'message' => 'Aucune vente trouvée pour ce produit sur cette période',
                'data' => null
            ], 404);
        }

        return new VenteProduitMoisAnneeResource($ventesProduitMois);
                                    
    }
    public function topClientsAnnee(int $annee){
        // On récupère l'utilisateur. Auth::user() détecte 
        // soit la session (Navigateur), soit le Token (Postman)
        $user = Auth::user();

        // // Si l'utilisateur n'est pas connecté, Laravel devrait déjà avoir redirigé
        // // via le middleware, mais on laisse une sécurité JSON au cas où.
        // if (!$user) {
        //     return response()->json(['message' => 'Unauthenticated.'], 401);
        // }

        $societeId = $user->last_active_societe_id ?? $user->societe_id;
        $topClients=Reglement::selectRaw('client_id, SUM(montant) as total_ca, clients.societe as nom')
                            ->join('clients','client_id','=','clients.id')
                            ->whereHas('document',function($query) use ($societeId){
                                $query->where('societe_id',$societeId);
                            })
                            ->whereYear('date_reglement','=',$annee)
                            ->groupBy('client_id', 'clients.societe')
                            ->orderByDesc('total_ca')
                            ->limit(5)
                            ->get();
        return ClientTop5Resource::collection($topClients);
    }

}
    
