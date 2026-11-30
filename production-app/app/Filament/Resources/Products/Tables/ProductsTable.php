<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Product;
use Filament\Actions\CreateAction;
use Filament\Support\Icons\Heroicon;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()->wrap(),
                TextColumn::make('mobile_summary')->label('Details')->state(fn (Product $record): string => 'MWK '.number_format($record->price_mwk).' · '.($record->available_stock ? $record->available_stock.' in stock' : 'Out of stock').' · '.($record->is_published ? 'Published' : 'Draft'))->wrap()->hiddenFrom('md'),
                TextColumn::make('category.name')->label('Category')->searchable()->visibleFrom('md'),
                TextColumn::make('slug')
                    ->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('price_mwk')
                    ->label('Price')->prefix('MWK ')->numeric()
                    ->sortable()->visibleFrom('md'),
                TextColumn::make('available_stock')->label('Stock')->numeric()->visibleFrom('md'),
                IconColumn::make('tracks_variants')->label('Variants')->boolean()->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_published')->label('Published')->boolean()->visibleFrom('md'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->emptyStateHeading(fn (): string => Product::exists() ? 'No matching products' : 'No products yet')
            ->emptyStateDescription(fn (): string => Product::exists() ? 'Try a different search or filter.' : 'Get started by adding your first product or importing an existing catalogue.')
            ->emptyStateIcon(Heroicon::OutlinedShoppingBag)
            ->emptyStateActions([CreateAction::make()->label('New product')->visible(fn (): bool => ! Product::exists())])
            ->filters([
                SelectFilter::make('category')->relationship('category', 'name')->searchable()->preload(),
                SelectFilter::make('availability')->label('Stock')->options(['low' => 'Low stock (1–2)', 'out' => 'Out of stock', 'in' => 'In stock'])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        if (! in_array($value, ['low', 'out', 'in'], true)) return $query;
                        $total = '(CASE WHEN products.tracks_variants = 1 THEN COALESCE((SELECT SUM(pv.stock_quantity) FROM product_variants pv WHERE pv.product_id = products.id), 0) ELSE products.stock_quantity END)';
                        return match ($value) {
                            'low' => $query->whereRaw($total.' BETWEEN ? AND ?', [1, 2]),
                            'out' => $query->whereRaw($total.' = ?', [0]),
                            'in' => $query->whereRaw($total.' > ?', [0]),
                        };
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
            ]);
    }
}
