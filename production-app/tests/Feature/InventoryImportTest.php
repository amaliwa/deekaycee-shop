<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use App\Services\ProductSpreadsheetImport;

class InventoryImportTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();
        return $user;
    }

    private function csv(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('inventory.csv', $content);
    }

    public function test_preview_and_commit_create_variants_only_after_confirmation(): void
    {
        $this->actingAs($this->owner());
        $csv = "name,slug,category,price_mwk,sku,colour,size,quantity,published,tracks_variants\nPolo,polo,,25000,P-M,Black,M,2,0,1\nPolo,polo,,25000,P-L,Black,L,3,0,1\n";
        $this->post('/owner/import/preview', ['file' => $this->csv($csv)])->assertRedirect('/owner/import');
        $this->assertDatabaseCount('products', 0);
        $this->get('/owner/import')->assertSee('P-M')->assertSee('P-L');
        $this->post('/owner/import/commit')->assertRedirect('/owner/import');
        $this->assertSame(5, Product::where('slug', 'polo')->firstOrFail()->available_stock);
        $this->assertDatabaseCount('product_variants', 2);
        $this->post('/owner/import/commit')->assertSessionHasErrors();
    }

    public function test_invalid_and_duplicate_rows_do_not_change_catalogue(): void
    {
        $this->actingAs($this->owner());
        $csv = "name,slug,category,price_mwk,sku,colour,size,quantity,published,tracks_variants\nPolo,polo,,25000,P-M,Black,M,-2,0,1\n";
        $this->post('/owner/import/preview', ['file' => $this->csv($csv)])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('products', 0);
    }

    public function test_non_owner_cannot_import(): void
    {
        $this->actingAs(User::factory()->create())->get('/owner/import')->assertForbidden();
    }

    public function test_excel_and_legacy_excel_files_can_be_read(): void
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->fromArray(ProductSpreadsheetImport::COLUMNS, null, 'A1');
        $sheet->fromArray(['Boot', 'boot', '', 1000, 'BOOT-38', 'Black', '38', 2, 0, 1], null, 'A2', true);
        foreach (['xlsx', 'xls'] as $format) {
            $path = tempnam(sys_get_temp_dir(), 'dkc');
            try {
                $writer = $format === 'xlsx' ? new Xlsx($book) : new Xls($book);
                $writer->save($path);
                $rows = app(ProductSpreadsheetImport::class)->read($path, $format);
                $this->assertSame('BOOT-38', $rows[0]['sku']);
                $this->assertSame('2', $rows[0]['quantity']);
            } finally { unlink($path); }
        }
        $book->disconnectWorksheets();
    }

    public function test_conflict_after_preview_imports_nothing(): void
    {
        $this->actingAs($this->owner());
        $csv = "name,slug,category,price_mwk,sku,colour,size,quantity,published,tracks_variants\nPolo,polo,,25000,P-M,Black,M,2,0,1\n";
        $this->post('/owner/import/preview', ['file' => $this->csv($csv)])->assertRedirect();
        Product::create(['name' => 'Existing', 'slug' => 'polo', 'price_mwk' => 5]);
        $this->post('/owner/import/commit')->assertSessionHasErrors('file');
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('product_variants', 0);
    }
}
