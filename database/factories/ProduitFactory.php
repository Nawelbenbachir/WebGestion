<?php

namespace Database\Factories;
use App\Models\Societe;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Produit>
 */
class ProduitFactory extends Factory
{
    public function definition(): array
    {
        $categories=[
            'Materiel'=>[
                'intro'=>['Ordinateur portable', 'Ordinateur de bureau', 'Imprimante laser', 'Imprimante jet d\'encre', 'Ecran LED', 'Ecran LCD'],
                'avantages'=>['Garantie 2 ans', 'Support client 24/7', 'Livraison gratuite'],
                'usage'=>['Utilisation professionnelle', 'Utilisation domestique']
            ],
            'Service'=>[
                'intro'=>['Installation', 'Maintenance', 'Formation', 'Consultation'],
                'avantages'=>['Support client 24/7', 'Expertise technique', 'Rapport détaillé'],
                'usage'=>['Service à distance', 'Service sur site']
            ],
            'Accessoire'=>[
                'intro'=>['Souris sans fil', 'Clavier mécanique', 'Casque audio', 'Webcam HD', 'Station d\'accueil'],
                'avantages'=>['Garantie 1 an', 'Support client 24/7', 'Livraison gratuite'],
                'usage'=>['Utilisation professionnelle', 'Utilisation domestique']
            ],
        ];
        $codeNumber = $this->faker->unique()->numberBetween(100, 9999);
        $category = $this->faker->randomElement(array_keys($categories));
        $intro = $this->faker->randomElement($categories[$category]['intro']);
        $avantage= $this->faker->randomElement($categories[$category]['avantages']);
        $usage= $this->faker->randomElement($categories[$category]['usage']);
        return [
            'id_societe'   => Societe::factory(), 
            'code_produit' => 'PRD-' . str_pad($codeNumber, 4, '0', STR_PAD_LEFT),
            'code_comptable' => $this->faker->numerify('7###'),
            'description'    => $intro . ' - ' . $avantage . ' - ' . $usage,
            'prix_ht'        => $this->faker->randomFloat(2, 5, 500), // entre 5€ et 500€
            'tva'            => $this->faker->randomElement([5.5, 10, 20]),
            'qt_stock'       => $this->faker->numberBetween(1, 200),
            'categorie'      => $category,
            
        ];
    }
}

