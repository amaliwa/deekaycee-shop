<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class InventoryExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->is_admin, 403);

        return response()->streamDownload(function () {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['product_id', 'name', 'slug', 'category', 'price_mwk', 'sku', 'colour', 'size', 'quantity', 'published', 'tracks_variants'], ',', '"', '');
            foreach (Product::with(['category', 'variants'])->orderBy('id')->lazy(100) as $product) {
                $variants = $product->tracks_variants && $product->variants->isNotEmpty() ? $product->variants : collect([null]);
                foreach ($variants as $variant) {
                    $safe = static function ($value) {
                        if (! is_string($value)) return $value;
                        return preg_match('/^[\x00-\x20]*[=+@\-\t\r]/u', $value) ? "'".$value : $value;
                    };
                    fputcsv($stream, array_map($safe, [$product->id, $product->name, $product->slug, $product->category?->name ?? '', $product->price_mwk, $variant?->sku ?? '', $variant?->colour ?? '', $variant?->size ?? '', $variant?->stock_quantity ?? ($product->tracks_variants ? 0 : $product->stock_quantity), $product->is_published ? 1 : 0, $product->tracks_variants ? 1 : 0]), ',', '"', '');
                }
            }
            fclose($stream);
        }, 'deekaycee-inventory.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function excel(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->is_admin, 403);
        return response()->streamDownload(function () {
            $book = new Spreadsheet();
            $sheet = $book->getActiveSheet();
            $headers = ['product_id', 'name', 'slug', 'category', 'price_mwk', 'sku', 'colour', 'size', 'quantity', 'published', 'tracks_variants'];
            $sheet->fromArray($headers, null, 'A1');
            $row = 2;
            foreach (Product::with(['category', 'variants'])->orderBy('id')->lazy(100) as $product) {
                $variants = $product->tracks_variants && $product->variants->isNotEmpty() ? $product->variants : collect([null]);
                foreach ($variants as $variant) {
                    $values = [$product->id, $product->name, $product->slug, $product->category?->name ?? '', $product->price_mwk, $variant?->sku ?? '', $variant?->colour ?? '', $variant?->size ?? '', $variant?->stock_quantity ?? ($product->tracks_variants ? 0 : $product->stock_quantity), (int) $product->is_published, (int) $product->tracks_variants];
                    foreach ($values as $index => $value) {
                        $sheet->getCell([$index + 1, $row])->setValueExplicit($value, is_int($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                    }
                    $row++;
                }
            }
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'deekaycee-inventory.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store']);
    }
}
