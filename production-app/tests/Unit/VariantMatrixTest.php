<?php

namespace Tests\Unit;

use App\Services\VariantMatrix;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VariantMatrixTest extends TestCase
{
    public function test_existing_quantities_and_skus_survive_adding_combinations(): void
    {
        $existing = ['record-7' => ['colour' => 'Black', 'size' => 'M', 'sku' => 'B-M', 'stock_quantity' => 7]];
        $rows = VariantMatrix::append($existing, ['Black', 'White'], ['M', 'L']);
        $this->assertCount(4, $rows);
        $this->assertSame($existing['record-7'], $rows['record-7']);
        $this->assertSame(7, collect($rows)->sum('stock_quantity'));
        $this->assertCount(4, VariantMatrix::append($rows, ['black'], ['M']));
    }

    public function test_requires_at_least_one_dimension(): void
    {
        $this->expectException(ValidationException::class);
        VariantMatrix::append([], [], []);
    }
}
