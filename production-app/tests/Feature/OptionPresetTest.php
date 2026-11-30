<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\OptionPreset;
use Database\Seeders\OptionPresetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Filament\Resources\Products\Pages\CreateProduct;
use Livewire\Livewire;

class OptionPresetTest extends TestCase
{
    use RefreshDatabase;

    public function test_suggestions_are_seeded_by_category_without_changing_stock(): void
    {
        $this->seed(OptionPresetSeeder::class);
        $shoes = Category::where('name', 'Shoes')->firstOrFail();
        $perfumes = Category::where('name', 'Perfumes')->firstOrFail();
        $this->assertContains('Burgundy', OptionPreset::suggestions($shoes->id, 'colour'));
        $this->assertContains('EU 38', OptionPreset::suggestions($shoes->id, 'size'));
        $this->assertNotContains('EU 38', OptionPreset::suggestions($perfumes->id, 'size'));
        $this->assertContains('100 ml', OptionPreset::suggestions($perfumes->id, 'size'));
        $this->assertDatabaseCount('products', 0);
        $count = OptionPreset::count();
        $this->seed(OptionPresetSeeder::class);
        $this->assertSame($count, OptionPreset::count());
    }

    public function test_subcategories_inherit_parent_suggestions(): void
    {
        $this->seed(OptionPresetSeeder::class);
        $shoes = Category::where('name', 'Shoes')->firstOrFail();
        $boots = Category::create(['name' => 'Boots', 'slug' => 'boots', 'parent_id' => $shoes->id]);
        $this->assertContains('EU 38', OptionPreset::suggestions($boots->id, 'size'));
    }

    public function test_product_editor_suggests_options_for_the_selected_category(): void
    {
        $this->seed(OptionPresetSeeder::class);
        $owner = User::factory()->create(); $owner->forceFill(['is_admin' => true])->save(); $this->actingAs($owner);
        $perfumes = Category::where('name', 'Perfumes')->firstOrFail();
        Livewire::test(CreateProduct::class)->fillForm(['category_id' => $perfumes->id, 'tracks_variants' => true, 'variants' => [['colour' => '', 'size' => '', 'stock_quantity' => 0]]])
            ->assertSee('100 ml');
    }

    public function test_swatch_is_optional_and_only_valid_hex_is_rendered(): void
    {
        $this->seed(OptionPresetSeeder::class);
        $this->assertSame('#6D1838', OptionPreset::swatch('burgundy'));
        $this->assertNull(OptionPreset::swatch('Multicolour'));
        OptionPreset::create(['kind' => 'colour', 'label' => 'Custom', 'colour_hex' => 'not-a-colour']);
        $this->assertNull(OptionPreset::swatch('Custom'));
    }

    public function test_colour_options_include_safe_swatches_and_keep_existing_custom_values(): void
    {
        $this->seed(OptionPresetSeeder::class);
        $options = OptionPreset::colourOptions('Shop custom');
        $this->assertStringContainsString('background-color:#6D1838', $options['Burgundy']);
        $this->assertArrayHasKey('Shop custom', $options);
        OptionPreset::create(['kind' => 'colour', 'label' => '<script>alert(1)</script>', 'colour_hex' => '#123456']);
        $this->assertStringNotContainsString('<script>', OptionPreset::colourOptions()['<script>alert(1)</script>']);
    }
}
