<?php

namespace App\Filament\Resources\OptionPresets\Pages;

use App\Filament\Resources\OptionPresets\OptionPresetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOptionPresets extends ListRecords
{
    protected static string $resource = OptionPresetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
