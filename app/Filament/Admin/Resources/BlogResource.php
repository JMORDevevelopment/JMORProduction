<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Forms\AdminFormLayout;
use App\Filament\Admin\Resources\BlogResource\Pages\CreateBlog;
use App\Filament\Admin\Resources\BlogResource\Pages\EditBlog;
use App\Filament\Admin\Resources\BlogResource\Pages\ListBlogs;
use App\Models\Blog;
use App\Support\MetaKeywords;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BlogResource extends Resource
{
    protected static ?string $model = Blog::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-pencil-square';

    protected static ?string $navigationLabel = 'Blog';

    protected static string|\UnitEnum|null $navigationGroup = 'CMS';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Blog Post';

    protected static ?string $pluralModelLabel = 'Blog Posts';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                AdminFormLayout::make(
                    main: [
                        AdminFormLayout::card('Content', [
                            TextInput::make('link')
                                ->label('Slug')
                                ->required()
                                ->maxLength(255)
                                ->unique(ignoreRecord: true)
                                ->dehydrated(),

                            TextInput::make('name')
                                ->label('Title')
                                ->required()
                                ->maxLength(255)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function ($set, $state) {
                                    $set('link', 'blog/'.Str::slug($state));
                                }),

                            RichEditor::make('description')
                                ->label('Content')
                                ->required(),
                        ]),

                        AdminFormLayout::card('SEO Settings', [
                            TextInput::make('meta_title')
                                ->dehydrateStateUsing(fn ($state) => $state ?? '')
                                ->label('Meta Title')
                                ->maxLength(255),

                            Textarea::make('meta_description')
                                ->dehydrateStateUsing(fn ($state) => $state ?? '')
                                ->label('Meta Description')
                                ->rows(3),

                            TagsInput::make('meta_keywords')
                                ->afterStateHydrated(function (TagsInput $component): void {
                                    $component->hydrateTags();

                                    $component->state(MetaKeywords::split($component->getState()));
                                })
                                ->dehydrateStateUsing(fn ($state): string => MetaKeywords::join($state))
                                ->mutateStateForValidationUsing(fn ($state): string => MetaKeywords::join($state))
                                ->separator(',')
                                ->splitKeys([','])
                                ->label('Meta Keywords')
                                ->rule('max:255'),
                        ]),
                    ],
                    side: [
                        AdminFormLayout::card('Image', [
                            FileUpload::make('image')
                                ->dehydrateStateUsing(fn ($state) => $state ?? '')
                                ->label('Image')
                                ->directory('uploads/blog')
                                ->disk('public_direct')
                                ->image()
                                ->imagePreviewHeight('200px')
                                ->imageEditor()
                                ->getUploadedFileUsing(
                                    fn (BaseFileUpload $component, string $file, string|array|null $storedFileNames): ?array => self::uploadedFileWithEncodedUrl($component, $file, $storedFileNames),
                                ),
                        ]),

                        AdminFormLayout::card('Publish', [
                            DateTimePicker::make('published')
                                ->label('Publish At')
                                ->default(now()),
                        ]),
                    ],
                ),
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
                    ->dateTime('m/d/Y h:i A')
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
            'index' => ListBlogs::route('/'),
            'create' => CreateBlog::route('/create'),
            'edit' => EditBlog::route('/{record}/edit'),
        ];
    }

    /**
     * Filament drops the URL of any stored file whose name contains a raw
     * space, because `Str::sanitizeUrl()` returns null for it, and FilePond
     * then renders `[object Object]` instead of the file name. The default
     * behaviour is reused and only the failed URL is rebuilt with every
     * path segment encoded.
     */
    private static function uploadedFileWithEncodedUrl(BaseFileUpload $component, string $file, string|array|null $storedFileNames): ?array
    {
        $uploadedFile = $component->getUploadedFile($file, $storedFileNames);

        if ($uploadedFile === null || ($uploadedFile['url'] ?? null) !== null) {
            return $uploadedFile;
        }

        $encodedPath = implode('/', array_map('rawurlencode', explode('/', $file)));

        $uploadedFile['url'] = Str::sanitizeUrl(Storage::disk($component->getDiskName())->url($encodedPath));

        return $uploadedFile;
    }
}
