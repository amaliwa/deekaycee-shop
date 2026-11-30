<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\OptionPreset;
use Illuminate\Database\Seeder;

class OptionPresetSeeder extends Seeder
{
    public function run(): void
    {
        $add = function (?int $categoryId, string $kind, array $values): void {
            foreach ($values as $index => $value) OptionPreset::firstOrCreate(['category_id' => $categoryId, 'kind' => $kind, 'label' => $value], ['sort_order' => $index]);
        };
        $add(null, 'colour', ['Black', 'White', 'Burgundy', 'Brown', 'Beige', 'Blue', 'Red', 'Pink', 'Green', 'Grey', 'Gold', 'Silver', 'Multicolour']);
        foreach (['Black'=>'#171717', 'White'=>'#FFFFFF', 'Burgundy'=>'#6D1838', 'Brown'=>'#795548', 'Beige'=>'#D9C3A0', 'Blue'=>'#315DA8', 'Red'=>'#C62828', 'Pink'=>'#E7829F', 'Green'=>'#3D804D', 'Grey'=>'#808080', 'Gold'=>'#C7A42D', 'Silver'=>'#B8BDC4'] as $label => $hex) {
            OptionPreset::whereNull('category_id')->where('kind', 'colour')->where('label', $label)->whereNull('colour_hex')->update(['colour_hex' => $hex]);
        }
        $sets = [
            'Shoes' => array_map(fn ($n) => 'EU '.$n, range(35, 46)),
            'Dresses' => ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'],
            'Shirts' => ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'],
            "Men's clothing" => ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'],
            "Women's clothing" => ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'],
            'Perfumes' => ['10 ml', '30 ml', '50 ml', '100 ml', '200 ml'],
            'Cosmetics' => ['10 ml', '30 ml', '50 ml', '100 ml', '200 ml', '250 ml', '50 g', '100 g', '250 g'],
            'Accessories' => ['One size'],
            'Fabric & tailoring' => ['50 cm', '1 m', '2 m', '3 m', '5 m'],
        ];
        foreach ($sets as $name => $values) {
            $category = Category::firstOrCreate(['slug' => \Illuminate\Support\Str::slug($name)], ['name' => $name]);
            $add($category->id, 'size', $values);
        }
    }
}
