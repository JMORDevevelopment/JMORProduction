<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Forms\AdminFormLayout;
use App\Filament\Admin\Resources\AdminUserResource\Pages\CreateAdminUser;
use App\Filament\Admin\Resources\AdminUserResource\Pages\EditAdminUser;
use App\Filament\Admin\Resources\AdminUserResource\Pages\ListAdminUsers;
use App\Models\Admin;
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
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class AdminUserResource extends Resource
{
    protected static ?string $model = Admin::class;

    protected static ?string $recordTitleAttribute = 'email';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationLabel = 'Admin Accounts';

    protected static string|\UnitEnum|null $navigationGroup = 'Users';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Admin Account';

    protected static ?string $pluralModelLabel = 'Admin Accounts';

    protected static ?string $slug = 'admin-users';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                AdminFormLayout::auto([
                    TextInput::make('firstname')
                        ->label('First Name')
                        ->required()
                        ->maxLength(30),

                    TextInput::make('lastname')
                        ->label('Last Name')
                        ->required()
                        ->maxLength(50),

                    TextInput::make('email')
                        ->label('Email')
                        ->required()
                        ->email()
                        ->maxLength(30)
                        ->unique(ignoreRecord: true),

                    TextInput::make('password')
                        ->label('Password')
                        ->password()
                        ->revealable()
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->nullable(fn (string $operation): bool => $operation === 'edit')
                        ->minLength(8)
                        ->maxLength(255)
                        ->helperText('Leave blank on edit to keep the current password.')
                        ->dehydrateStateUsing(fn ($state): ?string => filled($state) ? bcrypt($state) : null),

                    Select::make('role')
                        ->label('Role')
                        ->options(fn (): array => Role::where('guard_name', 'admin')
                            ->pluck('name', 'name')
                            ->all())
                        ->default(fn (): string => config('filament-shield.super_admin.name'))
                        ->formatStateUsing(fn ($state, $record): ?string => $record?->roles()->first()?->name
                            ?? ($record !== null && $record->isAdmin() ? config('filament-shield.super_admin.name') : null)
                            ?? $state)
                        ->helperText('The super_admin role has unrestricted access. All other roles get exactly the permissions you grant them under Roles.')
                        ->required(),

                    Select::make('status')
                        ->label('Status')
                        ->options([
                            1 => 'Public',
                            0 => 'Banned',
                        ])
                        ->default(1)
                        ->required(),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('admin_id')
                    ->label('ID')
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('firstname')
                    ->label('Name')
                    ->getStateUsing(fn ($record): string => trim("{$record->firstname} {$record->lastname}")),

                TextColumn::make('roles')
                    ->label('Role')
                    ->getStateUsing(fn ($record): string => $record->roles->pluck('name')->implode(', ')),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => (int) $state === 1 ? 'Public' : 'Banned')
                    ->color(fn ($state): string => (int) $state === 1 ? 'success' : 'danger'),

                TextColumn::make('last_login')
                    ->label('Last Login')
                    ->dateTime('m/d/Y h:i A')->timezone('America/New_York')
                    ->sortable(),
            ])
            ->defaultSort('admin_id', 'desc')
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
            'index' => ListAdminUsers::route('/'),
            'create' => CreateAdminUser::route('/create'),
            'edit' => EditAdminUser::route('/{record}/edit'),
        ];
    }
}
