<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\Category;
use App\Models\Road;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $categories = ['Accident', 'Police', 'Hazard', 'Roadworks', 'Traffic Jam'];

        foreach ($categories as $name) {
            Category::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'slug' => Str::slug($name)]
            );
        }

        $roads = [
            ['name' => 'Regional Road', 'locality' => 'Msida'],
            ['name' => 'Marsa Flyover', 'locality' => 'Marsa'],
            ['name' => 'Triq Aldo Moro', 'locality' => 'Marsaxlokk'],
            ['name' => 'Triq Dicembru 13', 'locality' => 'Marsaskala'],
        ];

        foreach ($roads as $r) {
            Road::firstOrCreate(
                ['slug' => Str::slug($r['name'])],
                ['name' => $r['name'], 'slug' => Str::slug($r['name']), 'locality' => $r['locality']]
            );
        }
    }
}
