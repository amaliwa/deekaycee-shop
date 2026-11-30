<?php

namespace App\Filament\Resources\OptionPresets;

use App\Filament\Resources\OptionPresets\Pages\CreateOptionPreset;
use App\Filament\Resources\OptionPresets\Pages\EditOptionPreset;
use App\Filament\Resources\OptionPresets\Pages\ListOptionPresets;
use App\Filament\Resources\OptionPresets\Schemas\OptionPresetForm;
use App\Filament\Resources\OptionPresets\Tables\OptionPresetsTable;
use App\Models\OptionPreset;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class OptionPresetResource extends Resource
{
    protected static ?string $model = OptionPreset::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?string $navigationLabel = 'Option suggestions';

    protected static ?string $modelLabel = 'option suggestion';

    public static function form(Schema $schema): Schema
    {
        return OptionPresetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OptionPresetsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOptionPresets::route('/'),
            'create' => CreateOptionPreset::route('/create'),
            'edit' => EditOptionPreset::route('/{record}/edit'),
        ];
    }
}
