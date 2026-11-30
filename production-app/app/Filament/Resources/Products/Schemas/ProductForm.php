<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Filament\Forms\Components\TagsInput;
use Filament\Schemas\Components\Actions;
use App\Services\VariantMatrix;
use Filament\Forms\Components\Hidden;
use Filament\Schemas\Components\Section;
use App\Models\OptionPreset;
use Illuminate\Support\HtmlString;
use Filament\Forms\Components\ColorPicker;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('category_id')
                    ->relationship('category', 'name')->searchable()->preload()->live(),
                TextInput::make('name')
                    ->required()->maxLength(255)->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug($state ?? '')) : null),
                TextInput::make('slug')
                    ->required()->maxLength(255)->unique(ignoreRecord: true)->helperText('Generated from the name; adjust it if another product has the same name.'),
                Textarea::make('description')
                    ->columnSpanFull(),
                TextInput::make('price_mwk')
                    ->required()
                    ->integer()->minValue(0)->prefix('MWK'),
                Toggle::make('is_published')
                    ->required(),
                Repeater::make('images')->relationship()->defaultItems(0)->orderColumn('position')->reorderableWithButtons()->schema([
                    FileUpload::make('path')->label('Photo')->disk('public')->directory('products')->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(5120)->optimize('webp', 82)->maxImageWidth(1600)->maxImageHeight(1600)->required(),
                    TextInput::make('alt_text')->label('Photo description'),
                ])->label('Product photos')->helperText('The first photo is the cover. Use the arrows to move a photo to the top. Remove a photo with the delete button and add a replacement.')->addActionLabel('Add photo')->columnSpanFull(),
                Section::make('Inventory')->schema([
                Select::make('tracks_variants')->label('How do you count stock for this product?')->options(['0' => 'One quantity for the whole product', '1' => 'Separate quantities by colour or size'])->formatStateUsing(fn ($state) => (string) (int) (bool) $state)->default('0')->required()->native(false)->live()
                    ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                        if ((bool) $state) $set('allocation_target', max(0, (int) $get('stock_quantity')));
                        else {
                            $total = collect($get('variants') ?? [])->sum(fn ($row) => max(0, (int) ($row['stock_quantity'] ?? 0)));
                            $target = $get('allocation_target');
                            $set('stock_quantity', $target !== null && (int) $target > 0 && $total !== (int) $target ? (int) $target : $total);
                            $set('allocation_target', null);
                        }
                    }),
                Hidden::make('allocation_target')->dehydrated(false),
                TextInput::make('stock_quantity')->label('Stock quantity')->required()->integer()->minValue(0)->default(0)
                    ->visible(fn (Get $get): bool => ! (bool) $get('tracks_variants'))->dehydratedWhenHidden()
                    ->prefixAction(Action::make('decreaseStock')->icon(Heroicon::OutlinedMinus)->label('Decrease quantity')->action(fn (Get $get, Set $set) => $set('stock_quantity', max(0, (int) $get('stock_quantity') - 1))))
                    ->suffixAction(Action::make('increaseStock')->icon(Heroicon::OutlinedPlus)->label('Increase quantity')->action(fn (Get $get, Set $set) => $set('stock_quantity', max(0, (int) $get('stock_quantity')) + 1))),
                Repeater::make('variants')->relationship()->defaultItems(0)->visible(fn (Get $get): bool => (bool) $get('tracks_variants'))->rules([fn () => function (string $attribute, $value, \Closure $fail): void {
                    $seen = [];
                    foreach ($value ?? [] as $row) {
                        $key = mb_strtolower(trim((string) ($row['colour'] ?? '')))."\0".mb_strtolower(trim((string) ($row['size'] ?? '')));
                        if (isset($seen[$key])) { $fail('Each colour and size combination must be unique.'); return; }
                        $seen[$key] = true;
                    }
                }])->schema([
                    Select::make('colour')->label('Colour')->placeholder('Select a colour')->options(fn (Get $get) => OptionPreset::colourOptions($get('colour')))->searchable()->allowHtml()->native(false)->live()
                        ->createOptionForm([TextInput::make('label')->label('Colour name')->required()->maxLength(100), ColorPicker::make('colour_hex')->label('Colour swatch')->hex()->required()])
                        ->createOptionUsing(function (array $data): string {
                            $label = trim($data['label']);
                            $existing = OptionPreset::query()->where('kind', 'colour')->whereNull('category_id')->whereRaw('LOWER(label) = ?', [mb_strtolower($label)])->first();
                            return ($existing ?? OptionPreset::create(['kind' => 'colour', 'label' => $label, 'colour_hex' => $data['colour_hex']]))->label;
                        })->dehydrateStateUsing(fn ($state) => trim((string) $state)),
                    TextInput::make('size')->label('Size or measurement')->placeholder('e.g. M, EU 38 or 100 ml')->datalist(fn (Get $get) => OptionPreset::suggestions($get('../../category_id') ? (int) $get('../../category_id') : null, 'size'))->live(onBlur: true)->default('')->maxLength(255)->dehydrateStateUsing(fn ($state) => trim((string) $state)),
                    TextInput::make('sku')->label('SKU')->maxLength(255),
                    TextInput::make('stock_quantity')->label('Quantity')->integer()->minValue(0)->required()->default(0)->live(onBlur: true)
                        ->prefixAction(Action::make('decreaseVariant')->icon(Heroicon::OutlinedMinus)->label('Decrease quantity')->action(fn (Get $get, Set $set) => $set('stock_quantity', max(0, (int) $get('stock_quantity') - 1))))
                        ->suffixAction(Action::make('increaseVariant')->icon(Heroicon::OutlinedPlus)->label('Increase quantity')->action(fn (Get $get, Set $set) => $set('stock_quantity', max(0, (int) $get('stock_quantity')) + 1))),
                ])->columns(2)->label('Stock by colour and size')->addActionLabel('Add colour or size')->columnSpanFull(),
                Section::make('Add several colours or sizes')->collapsible()->collapsed()->visible(fn (Get $get): bool => (bool) $get('tracks_variants'))->schema([
                    Select::make('matrix_colours')->label('Colours')->placeholder('Select colours')->multiple()->options(fn () => OptionPreset::colourOptions())->searchable()->allowHtml()->native(false)
                        ->createOptionForm([TextInput::make('label')->label('Colour name')->required()->maxLength(100), ColorPicker::make('colour_hex')->label('Colour swatch')->hex()->required()])
                        ->createOptionUsing(function (array $data): string {
                            $label = trim($data['label']);
                            $existing = OptionPreset::query()->where('kind', 'colour')->whereNull('category_id')->whereRaw('LOWER(label) = ?', [mb_strtolower($label)])->first();
                            return ($existing ?? OptionPreset::create(['kind' => 'colour', 'label' => $label, 'colour_hex' => $data['colour_hex']]))->label;
                        })->dehydrated(false),
                    TagsInput::make('matrix_sizes')->label('Sizes or measurements')->placeholder('Type a size and press Enter')->suggestions(fn (Get $get) => OptionPreset::suggestions($get('category_id') ? (int) $get('category_id') : null, 'size'))->dehydrated(false),
                    Actions::make([Action::make('addCombinations')->label('Add combinations')->action(function (Get $get, Set $set): void {
                        $set('variants', VariantMatrix::append($get('variants') ?? [], $get('matrix_colours') ?? [], $get('matrix_sizes') ?? []));
                    })])->key('matrix-builder')->columnSpanFull(),
                ])->columnSpanFull(),
                Placeholder::make('inventory_summary')->label('Inventory totals')->visible(fn (Get $get): bool => (bool) $get('tracks_variants'))
                    ->content(function (Get $get): string {
                        $rows = collect($get('variants') ?? []);
                        if ($rows->isEmpty()) return 'Add a variant to see stock totals.';
                        $total = $rows->sum(fn ($row) => max(0, (int) ($row['stock_quantity'] ?? 0)));
                        $byColour = $rows->groupBy(fn ($row) => trim($row['colour'] ?? '') ?: 'Unspecified colour')
                            ->map(fn ($group, $name) => $name.': '.$group->sum(fn ($row) => max(0, (int) ($row['stock_quantity'] ?? 0))))->implode(' · ');
                        $bySize = $rows->groupBy(fn ($row) => trim($row['size'] ?? '') ?: 'Unspecified size')
                            ->map(fn ($group, $name) => $name.': '.$group->sum(fn ($row) => max(0, (int) ($row['stock_quantity'] ?? 0))))->implode(' · ');
                        $target = $get('allocation_target');
                        $allocation = $target !== null ? " | {$total} of {$target} units assigned" : '';
                        return "Total: {$total}{$allocation} | Colours — {$byColour} | Sizes — {$bySize}";
                    })->columnSpanFull(),
                ])->columnSpanFull(),
            ]);
    }
}
