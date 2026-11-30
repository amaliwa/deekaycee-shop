<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\CreateAction;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Icons\Heroicon;
use Filament\Resources\Pages\ListRecords;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New product'),
            ActionGroup::make([
                Action::make('importInventory')->label('Import products')->url(route('owner.inventory.import')),
                Action::make('exportInventory')->label('Export inventory CSV')->url(route('owner.inventory.export')),
                Action::make('exportExcel')->label('Export inventory Excel')->url(route('owner.inventory.excel')),
            ])->label('Import / Export')->icon(Heroicon::OutlinedArrowDownTray)->button()->color('gray'),
        ];
    }
}
