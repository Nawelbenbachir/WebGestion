<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Produit;
use App\Models\Societe;
class ProduitSeeder extends Seeder
{
    public function run(): void
    {
        $societeIds=Societe::pluck('id')->toArray(); // Récupère tous les IDs des sociétés existantes
        if (empty($societeIds)) {
            $this->command->info('Aucune société trouvée. Veuillez exécuter SocieteSeeder avant ProduitSeeder.');
            return;
        }
        Produit::factory()->count(20)->create(['id_societe' => fn () => fake()->randomElement($societeIds),]); // crée 20 produits factices
    }
}

