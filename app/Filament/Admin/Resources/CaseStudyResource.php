<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Forms\AdminFormLayout;
use App\Filament\Admin\Resources\CaseStudyResource\Pages\CreateCaseStudy;
use App\Filament\Admin\Resources\CaseStudyResource\Pages\EditCaseStudy;
use App\Filament\Admin\Resources\CaseStudyResource\Pages\ListCaseStudies;
use App\Models\CaseStudy;
use App\Support\MetaKeywords;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CaseStudyResource extends Resource
{
    protected static ?string $model = CaseStudy::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationLabel = 'Case Studies';

    protected static string|\UnitEnum|null $navigationGroup = 'CMS';

    protected static ?int $navigationSort = 8;

    protected static ?string $modelLabel = 'Case Study';

    protected static ?string $pluralModelLabel = 'Case Studies';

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
                        }),

                    TextInput::make('link')
                        ->label('Slug')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->dehydrated(),

                    RichEditor::make('description')
                        ->required()
                        ->label('Content'),

                    FileUpload::make('image')
                        ->dehydrateStateUsing(fn ($state) => $state ?? '')
                        ->label('Thumbnail')
                        ->directory('uploads/case-studies')
                        ->disk('public_direct')
                        ->image()
                        ->columnSpanFull(),

                    DateTimePicker::make('published')
                        ->label('Published')
                        ->default(now())
                        ->timezone('America/New_York')
                        ->required(),

                    TextInput::make('meta_title')
                        ->dehydrateStateUsing(fn ($state) => $state ?? '')
                        ->label('Meta Title')
                        ->maxLength(255),

                    MetaKeywords::field()
                        ->label('Meta Keywords')
                        ->rule('max:255'),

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

                TextColumn::make('published')
                    ->label('Published')
                    ->dateTime('m/d/Y h:i A')->timezone('America/New_York')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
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
            'index' => ListCaseStudies::route('/'),
            'create' => CreateCaseStudy::route('/create'),
            'edit' => EditCaseStudy::route('/{record}/edit'),
        ];
    }
}
