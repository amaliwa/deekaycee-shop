<?php

namespace App\Filament\Resources\OptionPresets\Pages;

use App\Filament\Resources\OptionPresets\OptionPresetResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOptionPreset extends EditRecord
{
    protected static string $resource = OptionPresetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
