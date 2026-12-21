<?php

namespace App\Filament\Resources;

use App\Enum\UserStatusEnum;
use App\Enum\UserTypeEnum;
use App\Filament\Resources\UserResource\Pages;
use App\Models\Role;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.users');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.nav.users');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Account Details')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Forms\Components\TextInput::make('mobile')
                            ->tel()
                            ->nullable()
                            ->unique(ignoreRecord: true)
                            ->maxLength(20),
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('country_code')
                                    ->nullable()
                                    ->maxLength(10),
                                Forms\Components\TextInput::make('iso_code')
                                    ->nullable()
                                    ->maxLength(10),
                            ]),
                    ]),

                Forms\Components\Section::make('Access, Role & Status')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->options(self::userTypeOptions())
                            ->default(UserTypeEnum::ADMIN)
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('status')
                            ->options(self::userStatusOptions())
                            ->default(UserStatusEnum::ACTIVE)
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('roles')
                            ->relationship(
                                name: 'roles',
                                titleAttribute: 'slug',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->where('guard_name', 'api'),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Role $record): string => (string) ($record->name ?: $record->slug))
                            ->multiple()
                            ->preload()
                            ->searchable(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->inline(false),
                        Forms\Components\TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->maxLength(255)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText('Leave blank while editing to keep the current password.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('mobile')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => self::userTypeOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        UserTypeEnum::ADMIN => 'danger',
                        UserTypeEnum::COMPANY_OWNER => 'info',
                        UserTypeEnum::COMPANY_EMPLOYEE => 'warning',
                        UserTypeEnum::BROKER => 'primary',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        UserStatusEnum::ACTIVE => 'success',
                        UserStatusEnum::PENDING => 'warning',
                        UserStatusEnum::SUSPENDED, UserStatusEnum::REJECTED => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
                Tables\Columns\TextColumn::make('roles.slug')
                    ->label('Roles')
                    ->badge()
                    ->separator(','),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options(self::userTypeOptions()),
                Tables\Filters\SelectFilter::make('status')
                    ->options(self::userStatusOptions()),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function userTypeOptions(): array
    {
        return [
            UserTypeEnum::ADMIN => 'Admin',
            UserTypeEnum::INDIVIDUAL => 'Individual',
            UserTypeEnum::BROKER => 'Broker',
            UserTypeEnum::COMPANY_OWNER => 'Company Owner',
            UserTypeEnum::COMPANY_EMPLOYEE => 'Company Employee',
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function userStatusOptions(): array
    {
        return [
            UserStatusEnum::ACTIVE => 'Active',
            UserStatusEnum::PENDING => 'Pending',
            UserStatusEnum::SUSPENDED => 'Suspended',
            UserStatusEnum::REJECTED => 'Rejected',
        ];
    }
}
