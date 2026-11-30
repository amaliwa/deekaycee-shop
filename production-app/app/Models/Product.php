<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['category_id', 'name', 'slug', 'description', 'price_mwk', 'stock_quantity', 'tracks_variants', 'is_published'];

    protected function casts(): array
    {
        return ['tracks_variants' => 'boolean', 'is_published' => 'boolean'];
    }

    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function images(): HasMany { return $this->hasMany(ProductImage::class)->orderBy('position'); }
    public function variants(): HasMany { return $this->hasMany(ProductVariant::class); }

    public function getAvailableStockAttribute(): int
    {
        return $this->tracks_variants ? (int) $this->variants->sum('stock_quantity') : (int) $this->stock_quantity;
    }
}
