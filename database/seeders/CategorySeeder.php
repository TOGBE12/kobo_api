<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * CategorySeeder — Insere les categories systeme par defaut
 *
 * Ces categories sont partagees par TOUS les utilisateurs (user_id = null).
 * Elles correspondent aux categories definies dans le cahier des charges.
 *
 * Chaque categorie a :
 *  - name       : nom affiche dans l UI
 *  - icon       : nom de l icone Material (utilise dans Flutter)
 *  - color      : couleur hexadecimale de la categorie
 *  - is_default : true (categorie systeme)
 *  - user_id    : null (partagee par tous)
 *
 * Commande : php artisan db:seed --class=CategorySeeder
 *
 * Idempotent : firstOrCreate evite les doublons si on lance le seeder plusieurs fois.
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name'  => 'Alimentation',
                'icon'  => 'restaurant',
                'color' => '#E87722', // Orange Kobo
            ],
            [
                'name'  => 'Transport',
                'icon'  => 'directions_car',
                'color' => '#3498DB', // Bleu
            ],
            [
                'name'  => 'Logement',
                'icon'  => 'home',
                'color' => '#9B59B6', // Violet
            ],
            [
                'name'  => 'Sante',
                'icon'  => 'local_hospital',
                'color' => '#E74C3C', // Rouge
            ],
            [
                'name'  => 'Loisirs',
                'icon'  => 'sports_esports',
                'color' => '#F39C12', // Jaune
            ],
            [
                'name'  => 'Education',
                'icon'  => 'school',
                'color' => '#1ABC9C', // Vert menthe
            ],
            [
                'name'  => 'Vetements',
                'icon'  => 'checkroom',
                'color' => '#E91E63', // Rose
            ],
            [
                'name'  => 'Divers',
                'icon'  => 'category',
                'color' => '#95A5A6', // Gris
            ],
            [
                'name'  => 'Salaire',
                'icon'  => 'account_balance_wallet',
                'color' => '#27AE60', // Vert (revenu)
            ],
            [
                'name'  => 'Freelance',
                'icon'  => 'work',
                'color' => '#2ECC71', // Vert clair (revenu)
            ],
        ];

        foreach ($categories as $cat) {
            // firstOrCreate : cree seulement si n existe pas encore
            // Critere : name + user_id null (categorie systeme)
            Category::firstOrCreate(
                [
                    'name'    => $cat['name'],
                    'user_id' => null,
                ],
                [
                    'icon'       => $cat['icon'],
                    'color'      => $cat['color'],
                    'is_default' => true,
                    'user_id'    => null,
                ]
            );
        }

        $this->command->info(count($categories) . ' categories systeme inserees avec succes.');
    }
}
