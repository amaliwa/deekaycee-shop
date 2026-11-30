<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VariantMatrix
{
    public static function append(array $existing, array $colours, array $sizes): array
    {
        $clean = fn (array $values) => collect($values)->map(fn ($v) => trim((string) $v))->filter(fn ($v) => $v !== '')->unique(fn ($v) => mb_strtolower($v))->values()->all();
        $colours = $clean($colours); $sizes = $clean($sizes);
        if (! $colours && ! $sizes) throw ValidationException::withMessages(['data.matrix_colours' => 'Add at least one colour or size.']);
        $colours = $colours ?: ['']; $sizes = $sizes ?: [''];
        if (count($colours) * count($sizes) > 100 || count($existing) + count($colours) * count($sizes) > 200) throw ValidationException::withMessages(['data.matrix_colours' => 'Add no more than 100 combinations at once or 200 in total.']);
        $keys = [];
        foreach ($existing as $row) $keys[mb_strtolower(trim((string) ($row['colour'] ?? '')))."\0".mb_strtolower(trim((string) ($row['size'] ?? '')))] = true;
        foreach ($colours as $colour) foreach ($sizes as $size) {
            $key = mb_strtolower($colour)."\0".mb_strtolower($size);
            if (isset($keys[$key])) continue;
            $existing[(string) Str::uuid()] = ['colour' => $colour, 'size' => $size, 'sku' => null, 'stock_quantity' => 0];
            $keys[$key] = true;
        }
        return $existing;
    }
}
