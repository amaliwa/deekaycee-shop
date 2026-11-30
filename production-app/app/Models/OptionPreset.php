<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OptionPreset extends Model
{
    protected $fillable = ['category_id', 'kind', 'label', 'sort_order', 'colour_hex'];

    public static function swatch(?string $label): ?string
    {
        if (! $label) return null;
        $hex = static::query()->where('kind', 'colour')->whereNull('category_id')->whereRaw('LOWER(label) = ?', [mb_strtolower(trim($label))])->value('colour_hex');
        return is_string($hex) && preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? $hex : null;
    }

    public static function colourOptions(?string $current = null): array
    {
        $options = [];
        foreach (static::query()->where('kind', 'colour')->whereNull('category_id')->orderBy('sort_order')->orderBy('label')->get() as $preset) {
            $hex = is_string($preset->colour_hex) && preg_match('/^#[0-9a-fA-F]{6}$/', $preset->colour_hex) ? $preset->colour_hex : null;
            $dot = $hex ? '<span aria-hidden="true" style="display:inline-block;width:1rem;height:1rem;border-radius:50%;border:1px solid #888;background-color:'.$hex.';vertical-align:middle;margin-right:.5rem"></span>' : '';
            $options[$preset->label] = $dot.e($preset->label);
        }
        if (filled($current) && ! array_key_exists($current, $options)) $options[$current] = e($current).' (custom)';
        return $options;
    }

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Category::class); }

    public static function suggestions(?int $categoryId, string $kind): array
    {
        $ids = [];
        if ($categoryId) {
            $category = Category::find($categoryId);
            $seen = [];
            while ($category && ! isset($seen[$category->id])) {
                $seen[$category->id] = true;
                $ids[] = $category->id;
                $category = $category->parent_id ? Category::find($category->parent_id) : null;
            }
        }
        return static::query()->where('kind', $kind)->where(fn ($query) => $query->whereNull('category_id')->when($ids, fn ($q) => $q->orWhereIn('category_id', $ids)))
            ->orderBy('sort_order')->orderBy('label')->pluck('label')->unique()->values()->all();
    }
}
