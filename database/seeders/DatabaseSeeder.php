<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
   // database/seeders/CategorySeeder.php
public function run(): void
{
    $defaults = [
        ['name' => 'Alimentation', 'icon' => 'restaurant',    'color' => '#E87722'],
        ['name' => 'Transport',    'icon' => 'directions_car', 'color' => '#3498DB'],
        ['name' => 'Logement',     'icon' => 'home',           'color' => '#9B59B6'],
        ['name' => 'Santé',        'icon' => 'healing',        'color' => '#E74C3C'],
        ['name' => 'Loisirs',      'icon' => 'sports_esports', 'color' => '#F39C12'],
        ['name' => 'Éducation',    'icon' => 'school',         'color' => '#1ABC9C'],
        ['name' => 'Vêtements',    'icon' => 'checkroom',      'color' => '#E91E63'],
        ['name' => 'Divers',       'icon' => 'category',       'color' => '#95A5A6'],
    ];

    foreach ($defaults as $cat) {
        Category::create([...$cat, 'is_default' => true, 'user_id' => null]);
    }
}
}
