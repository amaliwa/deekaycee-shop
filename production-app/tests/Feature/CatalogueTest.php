<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Livewire\Livewire;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use Illuminate\Support\Facades\Storage;
use Filament\Auth\Pages\Login;
use App\Filament\Resources\Users\Pages\CreateUser;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\UploadedFile;
use Filament\Actions\Testing\TestAction;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_published_products_are_visible(): void
    {
        Product::create(['name' => 'Visible dress', 'slug' => 'visible-dress', 'price_mwk' => 2000, 'is_published' => true]);
        Product::create(['name' => 'Private draft', 'slug' => 'private-draft', 'price_mwk' => 1000, 'is_published' => false]);
        $this->get('/')->assertOk()->assertSee('Visible dress')->assertDontSee('Private draft');
        $this->get('/products/private-draft')->assertNotFound();
        $this->get('/products/visible-dress')->assertOk()->assertSee('Visible dress');
    }

    public function test_panel_access_requires_an_admin_flag(): void
    {
        $panel = Filament::getPanel('admin');
        $user = User::factory()->create();
        $this->assertFalse($user->canAccessPanel($panel));
        $user->forceFill(['is_admin' => true])->save();
        $this->assertTrue($user->fresh()->canAccessPanel($panel));
    }

    public function test_owner_can_sign_in_and_non_owner_cannot(): void
    {
        $owner = User::factory()->create(['password' => 'test-password-123']);
        $owner->forceFill(['is_admin' => true])->save();
        Livewire::test(Login::class)->fillForm(['email' => $owner->email, 'password' => 'test-password-123'])->call('authenticate')->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($owner);
        auth()->logout();
        $other = User::factory()->create(['password' => 'test-password-123']);
        Livewire::test(Login::class)->fillForm(['email' => $other->email, 'password' => 'test-password-123'])->call('authenticate')->assertHasFormErrors();
        $this->assertGuest();
    }

    public function test_owner_can_create_another_portal_user_with_a_hashed_password(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill(['is_admin' => true])->save();
        $this->actingAs($owner);
        Livewire::test(CreateUser::class)->fillForm([
            'name' => 'Shop Manager', 'email' => 'manager@example.test',
            'password' => 'strong-example-123', 'is_admin' => true,
        ])->call('create')->assertHasNoFormErrors();
        $manager = User::where('email', 'manager@example.test')->firstOrFail();
        $this->assertTrue((bool) $manager->is_admin);
        $this->assertTrue(Hash::check('strong-example-123', $manager->password));
        $this->get('/admin/profile')->assertOk();
    }

    public function test_variant_stock_is_calculated_from_variants(): void
    {
        $product = Product::create(['name' => 'Polo', 'slug' => 'polo', 'price_mwk' => 5000, 'stock_quantity' => 99, 'tracks_variants' => true, 'is_published' => true]);
        $product->variants()->create(['colour' => 'Black', 'size' => 'M', 'stock_quantity' => 2]);
        $product->variants()->create(['colour' => 'Black', 'size' => 'L', 'stock_quantity' => 3]);
        $this->assertSame(5, $product->fresh()->available_stock);
        $this->get('/')->assertSee('In stock');
        $this->get('/products/polo')->assertOk()->assertSee('Black · M')->assertSee('Black · L')->assertSee('Black+%C2%B7+M', false);
    }

    public function test_editor_shows_totals_by_colour_and_size(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill(['is_admin' => true])->save();
        $this->actingAs($owner);
        Livewire::test(CreateProduct::class)->fillForm([
            'tracks_variants' => true,
            'variants' => [
                ['colour' => 'Black', 'size' => 'M', 'stock_quantity' => 2],
                ['colour' => 'Black', 'size' => 'L', 'stock_quantity' => 3],
                ['colour' => 'White', 'size' => 'M', 'stock_quantity' => 4],
            ],
        ])->assertSee('Total: 9')->assertSee('Black: 5')->assertSee('White: 4')->assertSee('M: 6')->assertSee('L: 3');
    }

    public function test_owner_can_generate_and_save_colour_size_combinations(): void
    {
        $this->seed(\Database\Seeders\OptionPresetSeeder::class);
        $owner = User::factory()->create();
        $owner->forceFill(['is_admin' => true])->save();
        $this->actingAs($owner);
        Livewire::test(CreateProduct::class)->fillForm([
            'name' => 'Matrix shirt', 'slug' => 'matrix-shirt', 'price_mwk' => 2000,
            'stock_quantity' => 0, 'tracks_variants' => true, 'is_published' => false,
            'matrix_colours' => ['Black', 'White'], 'matrix_sizes' => ['M', 'L'],
        ])->callAction(TestAction::make('addCombinations')->schemaComponent('matrix-builder'))
          ->call('create')->assertHasNoFormErrors();
        $product = Product::where('slug', 'matrix-shirt')->firstOrFail();
        $this->assertCount(4, $product->variants);
        $this->assertSame(0, $product->available_stock);
    }

    public function test_switching_variant_stock_to_one_quantity_preserves_total(): void
    {
        $owner = User::factory()->create(); $owner->forceFill(['is_admin' => true])->save(); $this->actingAs($owner);
        $product = Product::create(['name' => 'Switch', 'slug' => 'switch', 'price_mwk' => 100, 'tracks_variants' => true]);
        $product->variants()->create(['colour' => 'Black', 'size' => 'M', 'stock_quantity' => 2]);
        $product->variants()->create(['colour' => 'Black', 'size' => 'L', 'stock_quantity' => 1]);
        Livewire::test(EditProduct::class, ['record' => $product->id])->set('data.tracks_variants', '0')
            ->assertSet('data.stock_quantity', 3)->call('save')->assertHasNoFormErrors();
        $this->assertSame(3, $product->fresh()->available_stock);
        $this->assertCount(2, $product->fresh()->variants);
    }

    public function test_existing_stock_must_be_assigned_before_switching_to_variants(): void
    {
        $owner = User::factory()->create(); $owner->forceFill(['is_admin' => true])->save(); $this->actingAs($owner);
        $product = Product::create(['name' => 'Simple', 'slug' => 'simple', 'price_mwk' => 100, 'stock_quantity' => 3, 'tracks_variants' => false]);
        $editor = Livewire::test(EditProduct::class, ['record' => $product->id])->set('data.tracks_variants', '1')
            ->assertSet('data.allocation_target', 3)->fillForm(['variants' => [['colour' => 'Black', 'size' => 'M', 'stock_quantity' => 2]]]);
        $editor->call('save')->assertHasFormErrors();
        $this->assertFalse($product->fresh()->tracks_variants);
        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_cancelled_allocation_retains_original_quantity(): void
    {
        $owner = User::factory()->create(); $owner->forceFill(['is_admin' => true])->save(); $this->actingAs($owner);
        $product = Product::create(['name' => 'Cancel', 'slug' => 'cancel', 'price_mwk' => 100, 'stock_quantity' => 3, 'tracks_variants' => false]);
        Livewire::test(EditProduct::class, ['record' => $product->id])->set('data.tracks_variants', '1')->set('data.tracks_variants', '0')
            ->assertSet('data.stock_quantity', 3)->call('save')->assertHasNoFormErrors();
        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_completed_allocation_preserves_stock_after_save(): void
    {
        $owner = User::factory()->create(); $owner->forceFill(['is_admin' => true])->save(); $this->actingAs($owner);
        $product = Product::create(['name' => 'Allocated', 'slug' => 'allocated', 'price_mwk' => 100, 'stock_quantity' => 3, 'tracks_variants' => false]);
        Livewire::test(EditProduct::class, ['record' => $product->id])->set('data.tracks_variants', '1')
            ->fillForm(['variants' => [['colour' => 'Burgundy', 'size' => 'M', 'stock_quantity' => 2], ['colour' => 'Burgundy', 'size' => 'L', 'stock_quantity' => 1]]])
            ->call('save')->assertHasNoFormErrors();
        $this->assertTrue($product->fresh()->tracks_variants);
        $this->assertSame(3, $product->fresh()->available_stock);
    }

    public function test_duplicate_colour_and_size_rows_are_reported_before_save(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill(['is_admin' => true])->save();
        $this->actingAs($owner);
        Livewire::test(CreateProduct::class)->fillForm([
            'name' => 'Duplicate', 'slug' => 'duplicate', 'price_mwk' => 1000,
            'stock_quantity' => 0, 'tracks_variants' => true,
            'variants' => [
                ['colour' => 'Black', 'size' => 'M', 'stock_quantity' => 1],
                ['colour' => 'black', 'size' => 'm', 'stock_quantity' => 2],
            ],
        ])->call('create')->assertHasFormErrors();
        $this->assertDatabaseMissing('products', ['slug' => 'duplicate']);
    }

    public function test_owner_stock_filters_use_total_variant_stock(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill(['is_admin' => true])->save();
        $this->actingAs($owner);
        $low = Product::create(['name' => 'Low polo', 'slug' => 'low-polo', 'price_mwk' => 100, 'tracks_variants' => true]);
        $low->variants()->create(['colour' => 'Black', 'size' => 'M', 'stock_quantity' => 2]);
        $out = Product::create(['name' => 'Empty shoe', 'slug' => 'empty-shoe', 'price_mwk' => 100, 'stock_quantity' => 0]);
        Livewire::test(ListProducts::class)->filterTable('availability', 'low')->assertCanSeeTableRecords([$low])->assertCanNotSeeTableRecords([$out]);
        Livewire::test(ListProducts::class)->filterTable('availability', 'out')->assertCanSeeTableRecords([$out])->assertCanNotSeeTableRecords([$low]);
    }

    public function test_inventory_export_requires_owner_access_and_includes_variant_rows(): void
    {
        $this->get('/owner/inventory.csv')->assertRedirect();
        $other = User::factory()->create();
        $this->actingAs($other)->get('/owner/inventory.csv')->assertForbidden();
        $other->forceFill(['is_admin' => true])->save();
        $product = Product::create(['name' => '=Injected', 'slug' => 'test-product', 'price_mwk' => 5000, 'tracks_variants' => true]);
        $product->variants()->create(['sku' => 'P-38', 'colour' => 'Black', 'size' => '38', 'stock_quantity' => 3]);
        $response = $this->actingAs($other->fresh())->get('/owner/inventory.csv')->assertOk();
        $this->assertStringContainsString("'=Injected", $response->streamedContent());
        $this->assertStringContainsString('P-38,Black,38,3', $response->streamedContent());
        $excel = $this->actingAs($other->fresh())->get('/owner/inventory.xlsx')->assertOk();
        $this->assertStringStartsWith('PK', $excel->streamedContent());
    }

    public function test_owner_can_replace_all_photos_and_the_storefront_preserves_order(): void
    {
        Storage::fake('public');
        foreach (['old.jpg', 'coffee.jpg', 'machine.jpg'] as $name) Storage::disk('public')->put('products/'.$name, 'test');
        $owner = User::factory()->create();
        $owner->forceFill(['is_admin' => true])->save();
        $this->actingAs($owner);
        $product = Product::create(['name' => 'Coffee', 'slug' => 'coffee', 'price_mwk' => 5000, 'stock_quantity' => 1, 'is_published' => true]);
        $product->images()->create(['path' => 'products/old.jpg', 'position' => 1]);
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['images' => [
                ['path' => ['products/coffee.jpg'], 'alt_text' => 'Coffee'],
                ['path' => ['products/machine.jpg'], 'alt_text' => 'Machine'],
            ]])->call('save')->assertHasNoFormErrors();
        $this->assertSame(['products/coffee.jpg', 'products/machine.jpg'], $product->fresh()->images->pluck('path')->all());
        $this->get('/products/coffee')->assertOk()->assertSeeInOrder(['products/coffee.jpg', 'products/machine.jpg']);
    }

    public function test_product_with_optional_variant_fields_can_be_created(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill(['is_admin' => true])->save();
        $this->actingAs($owner);
        Livewire::test(CreateProduct::class)->fillForm([
            'name' => 'Test shoes', 'slug' => 'test-shoes', 'price_mwk' => 5000,
            'stock_quantity' => 0, 'tracks_variants' => true, 'is_published' => false,
            'variants' => [['colour' => null, 'size' => null, 'sku' => null, 'stock_quantity' => 10]],
        ])->call('create')->assertHasNoFormErrors();
        $variant = Product::where('slug', 'test-shoes')->firstOrFail()->variants()->firstOrFail();
        $this->assertSame('', $variant->colour);
        $this->assertSame('', $variant->size);
        $this->assertSame(10, $variant->stock_quantity);
    }

    public function test_uploaded_product_photo_is_stored_as_webp(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $owner->forceFill(['is_admin' => true])->save();
        $this->actingAs($owner);
        Livewire::test(CreateProduct::class)->fillForm([
            'name' => 'Test photo', 'slug' => 'test-photo', 'price_mwk' => 100,
            'stock_quantity' => 1, 'tracks_variants' => false, 'is_published' => false,
            'images' => [['path' => [UploadedFile::fake()->image('original.jpg', 1800, 1200)], 'alt_text' => 'Test image']],
        ])->call('create')->assertHasNoFormErrors();
        $path = Product::where('slug', 'test-photo')->firstOrFail()->images()->firstOrFail()->path;
        $this->assertStringEndsWith('.webp', $path);
        $this->assertSame('image/webp', mime_content_type(Storage::disk('public')->path($path)));
        [$width, $height] = getimagesize(Storage::disk('public')->path($path));
        $this->assertLessThanOrEqual(1600, $width);
        $this->assertLessThanOrEqual(1600, $height);
    }

    public function test_owner_can_reorder_existing_photos_and_new_cover_reaches_storefront(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/first.jpg', 'first');
        Storage::disk('public')->put('products/second.jpg', 'second');
        $owner = User::factory()->create();
        $owner->forceFill(['is_admin' => true])->save();
        $this->actingAs($owner);
        $product = Product::create(['name' => 'Boot', 'slug' => 'boot', 'price_mwk' => 100, 'is_published' => true]);
        $product->images()->create(['path' => 'products/first.jpg', 'position' => 1]);
        $product->images()->create(['path' => 'products/second.jpg', 'position' => 2]);
        $editor = Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()]);
        $images = $editor->get('data.images');
        $editor->set('data.images', array_reverse($images, true))->call('save')->assertHasNoFormErrors();
        $this->assertSame(['products/second.jpg', 'products/first.jpg'], $product->fresh()->images->pluck('path')->all());
        $this->get('/products/boot')->assertOk()->assertSeeInOrder(['/storage/products/second.jpg', '/storage/products/first.jpg']);
    }
}
