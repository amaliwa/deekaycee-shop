<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (['Shoes', 'Dresses', 'Shirts', "Men's clothing", "Women's clothing", 'Accessories', 'Perfumes', 'Cosmetics'] as $name) {
            \App\Models\Category::firstOrCreate(['slug' => \Illuminate\Support\Str::slug($name)], ['name' => $name]);
        }
        $this->call(OptionPresetSeeder::class);
    }
}
