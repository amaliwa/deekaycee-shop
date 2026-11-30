<?php

namespace App\Filament\Resources\OptionPresets\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Forms\Components\ColorPicker;
use Filament\Schemas\Components\Utilities\Get;

class OptionPresetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('category_id')
                    ->relationship('category', 'name')->searchable()->preload()->label('Category')->helperText('Leave empty for a suggestion in every category.'),
                Select::make('kind')->label('Option type')->options(['colour' => 'Colour', 'size' => 'Size or measurement'])->required()->live(),
                TextInput::make('label')
                    ->label('Suggestion')->required()->maxLength(100),
                ColorPicker::make('colour_hex')->label('Colour swatch')->hex()->visible(fn (Get $get): bool => $get('kind') === 'colour')->helperText('Optional visual guide; the colour name remains visible.'),
                TextInput::make('sort_order')
                    ->label('Display order')->required()
                    ->integer()->minValue(0)
                    ->default(0),
            ]);
    }
}
