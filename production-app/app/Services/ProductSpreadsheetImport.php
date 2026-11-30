<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class ProductSpreadsheetImport
{
    public const COLUMNS = ['name', 'slug', 'category', 'price_mwk', 'sku', 'colour', 'size', 'quantity', 'published', 'tracks_variants'];

    public function read(string $path, string $type): array
    {
        $reader = IOFactory::createReader(match ($type) { 'csv' => 'Csv', 'xls' => 'Xls', 'xlsx' => 'Xlsx' });
        $reader->setReadDataOnly(true);
        $book = $reader->load($path);
        try {
            $sheet = $book->getSheet(0);
            if ($sheet->getHighestDataRow() > 201 || $sheet->getHighestDataColumn() !== 'J') {
                throw ValidationException::withMessages(['file' => 'Use the ten-column template and at most 200 product rows.']);
            }
            $headers = [];
            for ($i = 1; $i <= 10; $i++) $headers[] = trim((string) $sheet->getCell([$i, 1])->getValue());
            if ($headers !== self::COLUMNS) throw ValidationException::withMessages(['file' => 'The column headings do not match the import template.']);
            $rows = [];
            for ($row = 2; $row <= $sheet->getHighestDataRow(); $row++) {
                $values = [];
                foreach (range(1, 10) as $column) {
                    $cell = $sheet->getCell([$column, $row]);
                    if ($cell->getDataType() === DataType::TYPE_FORMULA) throw ValidationException::withMessages(['file' => "Row {$row}: formulas are not supported."]);
                    $values[] = trim((string) $cell->getFormattedValue());
                }
                if (implode('', $values) !== '') $rows[] = array_combine(self::COLUMNS, $values);
            }
            return $this->validateRows($rows);
        } finally { $book->disconnectWorksheets(); }
    }

    public function validateRows(array $rows): array
    {
        if (! count($rows) || count($rows) > 200) throw ValidationException::withMessages(['file' => 'Add between 1 and 200 product rows.']);
        $groups = []; $skus = []; $errors = [];
        foreach ($rows as $i => $row) {
            $line = $i + 2; $name = $row['name']; $slug = $row['slug'];
            if ($name === '' || mb_strlen($name) > 255 || $slug === '' || mb_strlen($slug) > 255 || Str::slug($slug) !== $slug) $errors[] = "Row {$line}: provide a name and a lowercase URL slug (for example black-polo).";
            foreach (['price_mwk', 'quantity'] as $field) if (! preg_match('/^\d{1,9}$/', $row[$field])) $errors[] = "Row {$line}: {$field} must be a non-negative whole number.";
            foreach (['published', 'tracks_variants'] as $field) if (! in_array($row[$field], ['0', '1'], true)) $errors[] = "Row {$line}: {$field} must be 0 or 1.";
            foreach (['sku', 'colour', 'size', 'category'] as $field) if (mb_strlen($row[$field]) > 255) $errors[] = "Row {$line}: {$field} is too long.";
            $categories = $row['category'] === '' ? collect() : Category::where('name', $row['category'])->get();
            if ($row['category'] !== '' && $categories->count() !== 1) $errors[] = "Row {$line}: category must match exactly one existing category.";
            $row['category_id'] = $categories->first()?->id;
            if ($row['sku'] !== '') {
                $key = mb_strtolower($row['sku']);
                if (isset($skus[$key]) || ProductVariant::where('sku', $row['sku'])->exists()) $errors[] = "Row {$line}: SKU is already in use.";
                $skus[$key] = true;
            }
            if (Product::where('slug', $slug)->exists()) $errors[] = "Row {$line}: product slug already exists; this import only adds new products.";
            if (isset($groups[$slug])) {
                $first = $groups[$slug][0];
                foreach (['name', 'category', 'price_mwk', 'published', 'tracks_variants'] as $field) if ($first[$field] !== $row[$field]) $errors[] = "Row {$line}: {$field} differs from other rows for this product.";
                if ($row['tracks_variants'] !== '1') $errors[] = "Row {$line}: simple products must have only one row.";
                foreach ($groups[$slug] as $previous) if (mb_strtolower($previous['colour']) === mb_strtolower($row['colour']) && mb_strtolower($previous['size']) === mb_strtolower($row['size'])) $errors[] = "Row {$line}: duplicate colour and size.";
            }
            if ($row['tracks_variants'] === '0' && ($row['sku'] !== '' || $row['colour'] !== '' || $row['size'] !== '')) $errors[] = "Row {$line}: enable tracks_variants for SKU, colour or size.";
            $groups[$slug][] = $row;
            $rows[$i] = $row;
        }
        if ($errors) throw ValidationException::withMessages(['file' => implode(' ', array_slice($errors, 0, 15))]);
        return $rows;
    }

    public function create(array $rows): int
    {
        return DB::transaction(function () use ($rows) {
            $rows = $this->validateRows($rows);
            foreach (collect($rows)->groupBy('slug') as $group) {
                $first = $group->first(); $tracks = $first['tracks_variants'] === '1';
                $product = Product::create(['name' => $first['name'], 'slug' => $first['slug'], 'category_id' => $first['category_id'], 'price_mwk' => (int) $first['price_mwk'], 'stock_quantity' => $tracks ? 0 : (int) $first['quantity'], 'tracks_variants' => $tracks, 'is_published' => $first['published'] === '1']);
                if ($tracks) foreach ($group as $row) $product->variants()->create(['sku' => $row['sku'] ?: null, 'colour' => $row['colour'], 'size' => $row['size'], 'stock_quantity' => (int) $row['quantity']]);
            }
            return collect($rows)->pluck('slug')->unique()->count();
        });
    }
}
