<?php

use Illuminate\Support\Facades\Route;
use App\Models\Product;
use App\Http\Controllers\InventoryExportController;
use App\Http\Controllers\InventoryImportController;

Route::get('/', function () {
    return view('storefront.index', ['products' => Product::query()->where('is_published', true)->with(['images', 'category', 'variants'])->latest()->get()]);
})->name('storefront.index');

Route::get('/products/{product:slug}', function (Product $product) {
    abort_unless($product->is_published, 404);
    return view('storefront.product', ['product' => $product->load(['images', 'category', 'variants'])]);
})->name('storefront.product');

Route::get('/owner/inventory.csv', InventoryExportController::class)->middleware('auth')->name('owner.inventory.export');
Route::get('/owner/inventory.xlsx', [InventoryExportController::class, 'excel'])->middleware('auth')->name('owner.inventory.excel');
Route::middleware('auth')->group(function () {
    Route::get('/owner/import', [InventoryImportController::class, 'index'])->name('owner.inventory.import');
    Route::get('/owner/import/template', [InventoryImportController::class, 'template'])->name('owner.inventory.template');
    Route::post('/owner/import/preview', [InventoryImportController::class, 'preview'])->name('owner.inventory.preview');
    Route::post('/owner/import/commit', [InventoryImportController::class, 'commit'])->name('owner.inventory.commit');
});
