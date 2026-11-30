<?php

namespace App\Filament\Resources\Products\Pages;

use Illuminate\Validation\ValidationException;

trait ChecksInventoryAllocation
{
    protected function beforeValidate(): void
    {
        if (! (bool) ($this->data['tracks_variants'] ?? false)) return;
        $rows = $this->data['variants'] ?? [];
        if (! count($rows)) throw ValidationException::withMessages(['data.variants' => 'Add at least one colour or size before saving.']);
        $target = $this->data['allocation_target'] ?? null;
        if ($target === null || (int) $target === 0) return;
        $total = collect($rows)->sum(fn ($row) => max(0, (int) ($row['stock_quantity'] ?? 0)));
        if ($total !== (int) $target) throw ValidationException::withMessages(['data.variants' => "Assign all {$target} existing units to the options before saving. Currently assigned: {$total}."]);
    }
}
