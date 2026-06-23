<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        \App\Models\Van::factory(5)->create();
        \App\Models\Product::factory(10)->create();
        
        $this->call([
            RoleSeeder::class,
        ]);
    }
}
