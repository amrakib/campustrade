<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public const CATEGORIES = [
        'Textbooks',
        'Electronics',
        'Furniture',
        'Clothing',
        'Sports & Outdoors',
        'Stationery',
        'Musical Instruments',
        'Tutoring',
        'Repairs & Services',
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $name) {
            Category::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
