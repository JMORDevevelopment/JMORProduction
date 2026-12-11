<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Forms\AdminFormLayout;
use App\Filament\Admin\Resources\PageResource\Pages\CreatePage;
use App\Filament\Admin\Resources\PageResource\Pages\EditPage;
use App\Filament\Admin\Resources\PageResource\Pages\ListPages;
use App\Models\Menu;
use App\Models\Page;
use Closure;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Pages';

    protected static string|\UnitEnum|null $navigationGroup = 'CMS';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Page';

    protected static ?string $pluralModelLabel = 'Pages';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                AdminFormLayout::auto([
                    TextInput::make('name')
                        ->label('Title')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function ($set, $state) {
                            $set('link', Str::slug($state));
                        })
                        ->rule(function ($record) {
                            return function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                $slug = Str::slug(trim((string) $value));

                                if ($slug === '') {
                                    $fail('The title must contain at least one letter or number.');

                                    return;
                                }

                                $query = Page::query()->where('link', $slug);

                                if ($record instanceof Page) {
                                    $query->where('id', '!=', $record->id);
                                }

                                if ($query->exists()) {
                                    $fail('A page with this URL slug already exists. Please choose a different title.');
                                }
                            };
                        }),

                    Select::make('menu_location')
                        ->label('Parent Menu')
                        ->options(function () {
                            return Menu::where('parent_id', 0)
                                ->orderBy('position')
                                ->pluck('title', 'id')
                                ->prepend('None (No Parent)', 0);
                        })
                        ->default(0),

                    Toggle::make('menu_status')
                        ->label('Show in Menu')
                        ->default(false),

                    Toggle::make('slider_status')
                        ->label('Show Slider')
                        ->default(false),

                    TextInput::make('priority')
                        ->label('Priority')
                        ->numeric()
                        ->default(0),

                    Textarea::make('description')
                        ->required()
                        ->label('Content')
                        ->rows(10),

                    FileUpload::make('image')
                        ->dehydrateStateUsing(fn ($state) => $state ?? '')
                        ->label('Thumbnail')
                        ->directory('uploads/pages')
                        ->disk('public_direct')
                        ->image()
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->columnSpanFull(),

                    TextInput::make('meta_title')
                        ->dehydrateStateUsing(fn ($state) => $state ?? '')
                        ->label('Meta Title')
                        ->maxLength(255),

                    TextInput::make('meta_keywords')
                        ->dehydrateStateUsing(fn ($state) => $state ?? '')
                        ->label('Meta Keywords')
                        ->maxLength(255),

                    Textarea::make('meta_description')
                        ->dehydrateStateUsing(fn ($state) => $state ?? '')
                        ->label('Meta Description')
                        ->rows(3),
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

                TextColumn::make('name')
                    ->label('Title')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('link')
                    ->label('Slug')
                    ->limit(40),

                TextColumn::make('menu_status')
                    ->label('In Menu')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No')
                    ->color(fn ($state) => $state ? 'success' : 'gray'),

                TextColumn::make('priority')
                    ->label('Priority')
                    ->sortable(),
            ])
            ->reorderable('priority')
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('menu_status')
                    ->label('Menu Status')
                    ->options([
                        1 => 'Shown',
                        0 => 'Hidden',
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
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
