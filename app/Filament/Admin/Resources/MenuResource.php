<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Forms\AdminFormLayout;
use App\Filament\Admin\Resources\MenuResource\Pages\CreateMenu;
use App\Filament\Admin\Resources\MenuResource\Pages\EditMenu;
use App\Filament\Admin\Resources\MenuResource\Pages\ListMenus;
use App\Models\Menu;
use App\Models\MenuGroup;
use Closure;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bars-3';

    protected static ?string $navigationLabel = 'Menu';

    protected static string|\UnitEnum|null $navigationGroup = 'CMS';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Menu Item';

    protected static ?string $pluralModelLabel = 'Menu Items';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                AdminFormLayout::auto([
                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('url')
                        ->label('URL')
                        ->nullable()
                        ->maxLength(255)
                        ->dehydrateStateUsing(fn ($state) => $state ?? '')
                        ->rule('regex:/^(?!\/\/)[^\s*]+$/')
                        ->rule(fn () => function (string $attribute, mixed $value, Closure $fail): void {
                            if (str_contains($value, '://')) {
                                if (! filter_var($value, FILTER_VALIDATE_URL)) {
                                    $fail('The URL must be a valid URL or a route name.');
                                }

                                return;
                            }

                            if (preg_match('/[^a-z0-9_\-.\/]/i', $value)) {
                                $fail('The URL must be a valid URL or a route name.');
                            }
                        }),

                    Select::make('parent_id')
                        ->label('Parent Menu')
                        ->options(function () {
                            return Menu::where('parent_id', 0)
                                ->orderBy('position')
                                ->pluck('title', 'id')
                                ->prepend('None (Top Level)', 0);
                        })
                        ->default(0)
                        ->required(),

                    Select::make('group_id')
                        ->label('Group')
                        ->options(fn () => MenuGroup::pluck('title', 'id'))
                        ->default(1),

                    Select::make('menu_type')
                        ->dehydrateStateUsing(fn ($state) => $state ?? '')
                        ->label('Menu Type')
                        ->options([
                            '' => 'None',
                            'Pages' => 'Pages',
                            'Jmor shows' => 'Jmor Shows',
                            'Packages' => 'Packages',
                        ])
                        ->default(''),

                    TextInput::make('position')
                        ->label('Position')
                        ->numeric()
                        ->default(0),

                    TextInput::make('page_id')
                        ->label('Page ID')
                        ->numeric()
                        ->default(0)
                        ->hidden(),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->sortable()
                    ->limit(50)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->wrap(),

                TextColumn::make('url')
                    ->label('URL')
                    ->limit(40)
                    ->tooltip(fn (?string $state): ?string => $state),

                TextColumn::make('parent.title')
                    ->label('Parent')
                    ->sortable(),

                TextColumn::make('group.title')
                    ->label('Group')
                    ->sortable(),

                TextColumn::make('menu_type')
                    ->label('Type')
                    ->sortable(),

                TextColumn::make('position')
                    ->label('Position')
                    ->sortable(),
            ])
            ->defaultSort('position', 'asc')
            ->reorderable('position')
            ->filters([
                SelectFilter::make('menu_type')
                    ->label('Type')
                    ->options([
                        '' => 'None',
                        'Pages' => 'Pages',
                        'Jmor shows' => 'Jmor Shows',
                        'Packages' => 'Packages',
                    ]),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActionsPosition(RecordActionsPosition::BeforeColumns)
            ->actions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ])
                    ->button()
                    ->label('Actions')
                    ->color('info'),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMenus::route('/'),
            'create' => CreateMenu::route('/create'),
            'edit' => EditMenu::route('/{record}/edit'),
        ];
    }
}
