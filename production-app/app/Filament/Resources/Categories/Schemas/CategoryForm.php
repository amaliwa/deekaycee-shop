<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()->maxLength(255)->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug($state ?? '')) : null),
                Select::make('parent_id')->label('Parent category')
                    ->options(fn (?\App\Models\Category $record) => \App\Models\Category::query()->whereNull('parent_id')->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))->orderBy('name')->pluck('name', 'id'))
                    ->searchable()->nullable()->helperText('Leave empty for a main category.'),
                TextInput::make('slug')
                    ->required()->maxLength(255)->unique(ignoreRecord: true),
            ]);
    }
}
