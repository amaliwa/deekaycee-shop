<?php

namespace App\Http\Controllers;

use App\Services\ProductSpreadsheetImport;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InventoryImportController extends Controller
{
    private function authorizeOwner(Request $request): void { abort_unless($request->user()?->is_admin, 403); }

    public function index(Request $request)
    {
        $this->authorizeOwner($request);
        return view('owner.import', ['rows' => $request->session()->get('product_import.rows', [])]);
    }

    public function template(Request $request)
    {
        $this->authorizeOwner($request);
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ProductSpreadsheetImport::COLUMNS, ',', '"', '');
            fputcsv($out, ['Sample polo', 'sample-polo', 'Shirts', '25000', 'POLO-BLK-M', 'Black', 'M', '2', '0', '1'], ',', '"', '');
            fclose($out);
        }, 'deekaycee-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function preview(Request $request, ProductSpreadsheetImport $import)
    {
        $this->authorizeOwner($request);
        $request->session()->forget('product_import');
        $request->validate(['file' => ['required', 'file', 'max:2048', 'extensions:csv,xls,xlsx']]);
        $file = $request->file('file');
        try { $rows = $import->read($file->getRealPath(), strtolower($file->getClientOriginalExtension())); }
        catch (ValidationException $e) { throw $e; }
        catch (\Throwable $e) { throw ValidationException::withMessages(['file' => 'Could not read this spreadsheet. Check its format and try again.']); }
        $request->session()->put('product_import', ['rows' => $rows, 'owner' => $request->user()->id, 'expires' => now()->addMinutes(30)->timestamp]);
        return redirect()->route('owner.inventory.import');
    }

    public function commit(Request $request, ProductSpreadsheetImport $import)
    {
        $this->authorizeOwner($request);
        $draft = $request->session()->pull('product_import');
        if (! $draft || $draft['owner'] !== $request->user()->id || $draft['expires'] < now()->timestamp) return redirect()->route('owner.inventory.import')->withErrors(['file' => 'The preview expired. Upload the file again.']);
        try { $count = $import->create($draft['rows']); }
        catch (\Throwable $e) {
            report($e);
            return redirect()->route('owner.inventory.import')->withErrors(['file' => 'Nothing was imported. Check for existing slugs or SKUs, then upload the file again.']);
        }
        return redirect()->route('owner.inventory.import')->with('status', "Imported {$count} new products.");
    }
}
