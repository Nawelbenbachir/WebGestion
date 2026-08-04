<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use App\Providers\RouteServiceProvider; 
use App\Models\ActiviteLog;
use App\Traits\Loggable;
use App\Models\User;


class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        // La vue de login est maintenant simple, sans sélecteur de société.
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request and set the active society context.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate(); //  Authentifie l'utilisateur (Email/Password)
        $request->session()->regenerate();

        $user = Auth::user();
        
        //  Déterminer les sociétés accessibles (Propriétaire + Collaborateur)
        // La méthode 'societes' dans User doit inclure un merge de ownedSocietes et societes
        $availableSocietes = $user->ownedSocietes->merge($user->societes)->unique('id');
        $societesCount = $availableSocietes->count();


        if ($societesCount === 0) {
            //  L'utilisateur n'a aucune société liée.
            
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            //  On redirige vers le LOGIN avec un message d'ERREUR
         
            return redirect()->route('login')->withErrors([
                'email' => 'Accès refusé : Votre compte n\'est rattaché à aucune société active. Veuillez contacter votre administrateur.',
            ]);
        }

        //  L'utilisateur a au moins une société.
        
        $targetSocieteId = null;

        //  Vérifier la préférence persistante (last_active_societe_id)
        if ($user->last_active_societe_id && $availableSocietes->contains('id', $user->last_active_societe_id)) {
            // Si la préférence existe et est valide pour cet utilisateur, on l'utilise
            $targetSocieteId = $user->last_active_societe_id;
        } 
        
        //  Si l'utilisateur n'a qu'une seule société (même sans préférence persistante)
        elseif ($societesCount === 1) {
            $uniqueSociete = $availableSocietes->first();
            $targetSocieteId = $uniqueSociete->id;
        }
        
        // Définir la session et la préférence BDD si un ID cible a été trouvé
        if ($targetSocieteId) {
            session(['current_societe_id' => $targetSocieteId]);
            
            // Mettre à jour la colonne last_active_societe_id si elle est différente de l'actuelle
            if ($user->last_active_societe_id !== $targetSocieteId) {
                 $user->update(['last_active_societe_id' => $targetSocieteId]);
            }
            // Log de connexion
            ActiviteLog::create([
                'user_id'    => $user->id,
                'societe_id' => $targetSocieteId,
                'action'     => 'connexion',
                'modele'     => 'ActiviteLog', 
            ]);
            // $user->logActivite('connexion');
        }
        
       
        if (Auth::user()->date_derniere_modif_mdp) {
            $monthSinceLastChange = now()->diffInMonths(Auth::user()->date_derniere_modif_mdp);
            if ($monthSinceLastChange >= 1) {
                return redirect()->route('users.edit')->withErrors('Votre mot de passe a expiré. Veuillez le changer pour continuer.');
            }
        }
        return redirect()->intended('/tableau-de-bord'); 
    }
    
    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        // Oublier la société active de la session
        $request->session()->forget('current_societe_id'); 
        
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}