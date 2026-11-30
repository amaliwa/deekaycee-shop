<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_offers_categories_from_published_products_only(): void
    {
        $dresses = Category::create(['name' => 'Dresses', 'slug' => 'dresses']);
        $draftCategory = Category::create(['name' => 'Draft category', 'slug' => 'draft-category']);
        Product::create(['category_id' => $dresses->id, 'name' => 'Burgundy dress', 'slug' => 'burgundy-dress', 'price_mwk' => 2000, 'is_published' => true]);
        Product::create(['category_id' => $draftCategory->id, 'name' => 'Draft item', 'slug' => 'draft-item', 'price_mwk' => 1000, 'is_published' => false]);

        $response = $this->get('/');

        $response->assertOk()->assertSee('Dresses')->assertSee('Burgundy dress')->assertDontSee('Draft category')->assertDontSee('Draft item');
    }
}
