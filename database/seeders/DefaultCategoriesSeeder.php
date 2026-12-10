<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DefaultCategoriesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Laravel', 'Web Development', 'JavaScript', 'Tools & Resources', 'Productivity', 'Tech News'] as $name) {
            // If your categories table has more required columns (icon, colour...), add them to the 2nd array.
            Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
