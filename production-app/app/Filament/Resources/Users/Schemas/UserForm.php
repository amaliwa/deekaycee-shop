<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                TextInput::make('password')->password()->revealable()->required(fn (string $operation) => $operation === 'create')
                    ->rule(Password::min(12))->dehydrated(fn ($state) => filled($state))
                    ->helperText('Leave blank when editing to keep the existing password.'),
                Toggle::make('is_admin')->label('Owner portal access')->default(false)
                    ->disabled(fn (?\App\Models\User $record) => $record && $record->is(auth()->user()))
                    ->helperText('Portal users have full access to products, categories and accounts.'),
            ]);
    }
}
