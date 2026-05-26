<?php

namespace App\View\Composers;

use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use App\Models\Client;
use App\Models\EnTeteDocument;
use Carbon\Carbon;
use App\Models\Reglement;
use App\Models\Produit;

class DashboardComposer
{
    /**
     * Bind data to the view.
     */
    public function compose(View $view): void
    {
        // On récupère l'ID de la société active à partir de la session.
        $currentSocieteId = session('current_societe_id'); 

        // Si aucune société n'est sélectionnée  
        // on passe des valeurs par défaut pour éviter des erreurs.
        if (!$currentSocieteId) {
            $view->with([
                'monthly_ca' => 0,
                'pending_quotes_count' => 0,
                'unpaid_total' => 0,
                'new_clients_count' => 0,
                'latestInvoices' => collect(),
                'clients_count' => 0,     
                'reglements_count' => 0,
                'products_count'=>0,
                'devis_count'=>0,
                'factures_count'=>0,
                'avoirs_count'=>0,
                'low_stock_products'=>collect(),
                'low_stock_count'=>0,
                'ca_6_mois'=>0,
                'graphe_ca'=>collect(),
                'top_clients'=>collect(),
                'monthly_ca' => 0,
           
            ]);
            return;
        }

        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();
        $start6MonthsAgo=Carbon::now()->subMonths(6)->startOfMonth();
        $anneeSelectionnee= request('annee', Carbon::now()->year);
        //CA par client par année 
        $caParClient=Reglement::selectRaw('client_id,SUM(montant) as total_ca,clients.societe as nom_client')
                        ->join('clients','client_id','=','clients.id')
                        ->whereHas('document',function($query)use($currentSocieteId){
                            $query->where('societe_id',$currentSocieteId);
                                  
                        })
                        ->where('date_reglement','>=', Carbon::createFromDate($anneeSelectionnee, 1, 1)->startOfDay())
                        ->where('date_reglement','<=', Carbon::createFromDate($anneeSelectionnee, 12, 31)->endOfDay())
                        ->groupBy('client_id','clients.societe')
                        ->orderByDesc('total_ca')
                        ->get();
        //Chiffre d'affaires des 6 derniers mois
        $months6_ca = Reglement::whereHas('document', function ($query) use ($currentSocieteId) {
                            $query->where('societe_id', $currentSocieteId);
                                  
                        })
                        ->whereBetween('date_reglement', [$start6MonthsAgo, $endOfMonth])
                        ->sum('montant');
        //  Chiffre d'Affaires du Mois 
        $monthly_ca = Reglement::whereHas('document', function ($query) use ($currentSocieteId) {
                            $query->where('societe_id', $currentSocieteId);
                                  
                        })
                        ->whereBetween('date_reglement', [$startOfMonth, $endOfMonth])
                        ->sum('montant');
        //graphe ca par mois (6 derniers mois)
        $graphe_ca=Reglement::selectRaw( 'MONTH(date_reglement) as mois, SUM(montant) as montant')
                        ->whereHas('document',function($query)use($currentSocieteId){
                            $query->where('societe_id', $currentSocieteId);
                        })
                        ->whereBetween('date_reglement', [$start6MonthsAgo, $endOfMonth])
                        ->groupBy('mois')
                        ->orderBy('mois')
                        ->get();
        // Devis en attente 
        $pending_quotes_count = EnTeteDocument::where('societe_id', $currentSocieteId)
                                    ->where('type_document', 'D')
                                     ->whereIn('statut',['brouillon', 'envoye'])
                                     ->count();

        // Total des Factures pas encore payées
        $unpaid_total = EnTeteDocument::where('societe_id', $currentSocieteId)
                                ->where('type_document', 'F')
                               ->whereIn('statut',['brouillon', 'envoye'])
                               ->sum('solde');

        //  Nouveaux Clients (Mois) 
        $new_clients_count = Client::where('id_societe', $currentSocieteId)
                                   ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                                   ->count();
        //Récupération TOP5 clients par CA (6 derniers mois)
        $top_clients=Reglement::selectRaw('client_id, SUM(montant) as total_ca, clients.societe as nom_client')
                            ->join('clients', 'client_id', '=', 'clients.id')
                            ->whereHas('document', function ($query) use ($currentSocieteId) {
                            $query->where('societe_id', $currentSocieteId);
                                  
                        })
                        ->whereBetween('date_reglement', [$start6MonthsAgo, $endOfMonth])
                        ->groupBy('client_id','clients.societe')
                        ->orderBydesc('total_ca')
                        ->limit(5)
                        ->get();
        
        // Récupération des dernières factures 
        $latestInvoices = EnTeteDocument::where('societe_id', $currentSocieteId)
                                    ->where('type_document', 'F')
                                    ->orderBy('created_at', 'desc')
                                    ->limit(5) // Limite l'affichage à 5 lignes
                                    ->get();
        //Récupération du nombre de produits 

        $products_count= Produit::where('id_societe', $currentSocieteId)
                            ->count();
        $devis_count=EnTeteDocument::where('societe_id', $currentSocieteId)
                                    ->where('type_document', 'D')
                                    ->count();
        $factures_count= EnTeteDocument::where('societe_id', $currentSocieteId)
                                    ->where('type_document', 'F')
                                    ->count();
        $avoirs_count= EnTeteDocument::where('societe_id', $currentSocieteId)
                                    ->where('type_document', 'A')
                                    ->count();
        $clients_count= Client::where('id_societe', $currentSocieteId)
                            ->count();
        $reglements_count= Reglement::whereHas('document', function ($query) use ($currentSocieteId) {
                                    $query->where('societe_id', $currentSocieteId);
                                })
                                ->count();
        $low_stock_products = Produit::where('id_societe', $currentSocieteId)
            ->where('qt_stock', '<=', 5)
            ->orderBy('qt_stock', 'asc')
            ->get();
        // On transmet les variables à la vue
        $view->with([
            'ca_6_mois'=>$months6_ca,
            'monthly_ca' => $monthly_ca,
            'pending_quotes_count' => $pending_quotes_count,
            'unpaid_total' => $unpaid_total,
            'new_clients_count' => $new_clients_count,
            'latestInvoices' => $latestInvoices,
            'products_count'=>$products_count,
            'devis_count'=>$devis_count,
            'factures_count'=>$factures_count,
            'avoirs_count'=>$avoirs_count,
            'clients_count'=>$clients_count,
            'top_clients'=>$top_clients,
            'reglements_count'=>$reglements_count,
            'low_stock_products'=>$low_stock_products,
            'low_stock_count'=>$low_stock_products->count(),
            'graphe_ca'=>$graphe_ca,
            'ca_client'=>$caParClient,

        ]);
    }
}