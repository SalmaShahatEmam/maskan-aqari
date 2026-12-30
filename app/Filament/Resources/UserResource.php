<?php

namespace App\Filament\Resources;

use App\Enum\UserStatusEnum;
use App\Enum\UserTypeEnum;
use App\Filament\Resources\UserResource\Pages;
use App\Models\Role;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'accounts';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('filament.users.model_label');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.users');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.nav.users');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = User::query()->where('status', UserStatusEnum::PENDING)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'mobile'];
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        $isAr = app()->getLocale() === 'ar';

        return $infolist
            ->schema([
                Infolists\Components\Section::make()
                    ->schema([
                        Infolists\Components\ViewEntry::make('profile_overview')
                            ->hiddenLabel()
                            ->view('filament.users.profile-overview'),
                    ]),
                Infolists\Components\Section::make($isAr ? 'تفاصيل الحساب والصلاحيات' : 'Account & Access Details')
                    ->icon('heroicon-o-identification')
                    ->schema([
                        Infolists\Components\ViewEntry::make('contact_details')
                            ->hiddenLabel()
                            ->view('filament.users.contact-details'),
                    ]),
            ]);
    }

    public static function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Section::make(__('filament.users.sections.account_details'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('filament.users.fields.name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->label(__('filament.users.fields.email'))
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Forms\Components\TextInput::make('mobile')
                            ->label(__('filament.users.fields.mobile'))
                            ->tel()
                            ->nullable()
                            ->unique(ignoreRecord: true)
                            ->maxLength(20),
                        Forms\Components\Grid::make(['default' => 2])
                            ->schema([
                                Forms\Components\TextInput::make('country_code')
                                    ->label(__('filament.users.fields.country_code'))
                                    ->default('+20')
                                    ->nullable()
                                    ->maxLength(10),
                                Forms\Components\TextInput::make('iso_code')
                                    ->label(__('filament.users.fields.iso_code'))
                                    ->default('EG')
                                    ->nullable()
                                    ->maxLength(10),
                            ]),
                    ]),

                Forms\Components\Section::make(__('filament.users.sections.access_role_status'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->label(__('filament.users.fields.type'))
                            ->options(self::userTypeOptions())
                            ->default(UserTypeEnum::ADMIN)
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('status')
                            ->label(__('filament.users.fields.status'))
                            ->options(self::userStatusOptions())
                            ->default(UserStatusEnum::ACTIVE)
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('roles')
                            ->label(__('filament.users.fields.roles'))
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
                            ->label(__('filament.users.fields.is_active'))
                            ->default(true)
                            ->inline(false),
                    ]),

                Forms\Components\Section::make($isAr ? 'الأمان وكلمة المرور' : 'Security & Password')
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Forms\Components\TextInput::make('password')
                            ->label(__('filament.users.fields.password'))
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->maxLength(255)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(__('filament.users.helpers.password'))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        $isAr = app()->getLocale() === 'ar';

        return $table
            ->searchPlaceholder($isAr ? 'ابحث بالاسم، البريد، أو الجوال...' : 'Search by name, email, or mobile...')
            ->modifyQueryUsing(function (Builder $query): Builder {
                return $query->where(function (Builder $q): void {
                    $q->whereNull('users.email')
                        ->orWhere('users.email', '')
                        ->orWhereRaw(
                            'users.id = COALESCE('
                            . '(SELECT MAX(u2.id) FROM users u2 WHERE LOWER(u2.email) = LOWER(users.email) AND u2.deleted_at IS NULL), '
                            . '(SELECT MAX(u3.id) FROM users u3 WHERE LOWER(u3.email) = LOWER(users.email))'
                            . ')'
                        );
                });
            })
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label(__('filament.users.fields.id'))
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label(__('filament.users.fields.name'))
                    ->state(fn (User $record): ?string => self::resolveDisplayName($record))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search): void {
                            $q->where('name', 'LIKE', "%{$search}%")
                                ->orWhereHas('broker', fn (Builder $b) => $b
                                    ->where('name', 'LIKE', "%{$search}%")
                                    ->orWhere('display_name', 'LIKE', "%{$search}%"))
                                ->orWhereHas('owner', fn (Builder $o) => $o
                                    ->where('name', 'LIKE', "%{$search}%"))
                                ->orWhereHas('ownedCompany', fn (Builder $c) => $c
                                    ->where('name', 'LIKE', "%{$search}%"))
                                ->orWhereHas('employee', fn (Builder $e) => $e
                                    ->where('name', 'LIKE', "%{$search}%"))
                                ->orWhereHas('company', fn (Builder $c) => $c
                                    ->where('name', 'LIKE', "%{$search}%"));
                        });
                    })
                    ->sortable()
                    ->limit(24)
                    ->tooltip(fn (User $record): ?string => self::resolveDisplayName($record)),
                Tables\Columns\TextColumn::make('email')
                    ->label(__('filament.users.fields.email'))
                    ->searchable()
                    ->sortable()
                    ->limit(26)
                    ->tooltip(fn (User $record): ?string => $record->email),
                Tables\Columns\TextColumn::make('mobile')
                    ->label(__('filament.users.fields.mobile'))
                    ->formatStateUsing(fn (?string $state, User $record): string => filled($state)
                        ? trim(($record->country_code ? $record->country_code . ' ' : '') . $state)
                        : '—')
                    ->extraAttributes(['dir' => 'ltr', 'class' => 'maskan-phone'])
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('type')
                    ->label(__('filament.users.fields.type'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => self::userTypeOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        UserTypeEnum::ADMIN => 'danger',
                        UserTypeEnum::COMPANY_OWNER => 'info',
                        UserTypeEnum::COMPANY_EMPLOYEE => 'warning',
                        UserTypeEnum::BROKER => 'primary',
                        UserTypeEnum::OWNER => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('filament.users.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => self::userStatusOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        UserStatusEnum::ACTIVE => 'success',
                        UserStatusEnum::PENDING => 'warning',
                        UserStatusEnum::SUSPENDED, UserStatusEnum::REJECTED => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('filament.users.fields.is_active'))
                    ->boolean()
                    ->sortable(),
                Tables\Columns\TextColumn::make('roles.slug')
                    ->label(__('filament.users.fields.roles'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => self::translateRole($state))
                    ->separator(',')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('filament.users.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label(__('filament.users.fields.type'))
                    ->options(self::userTypeOptions()),
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('filament.users.fields.status'))
                    ->options(self::userStatusOptions()),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('filament.users.fields.is_active')),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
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
            ->with(['broker', 'owner', 'ownedCompany', 'employee', 'company', 'roles'])
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    private static function resolveDisplayName(User $record): ?string
    {
        $candidates = [
            $record->name,
            $record->broker?->name,
            $record->broker?->display_name,
            $record->owner?->name,
            $record->ownedCompany?->name,
            $record->employee?->name,
            $record->company?->name,
        ];

        foreach ($candidates as $value) {
            if (filled($value)) {
                return trim((string) $value);
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private static function userTypeOptions(): array
    {
        return [
            UserTypeEnum::ADMIN => __('filament.users.types.admin'),
            UserTypeEnum::OWNER => __('filament.users.types.owner'),
            UserTypeEnum::BROKER => __('filament.users.types.broker'),
            UserTypeEnum::COMPANY_OWNER => __('filament.users.types.company_owner'),
            UserTypeEnum::COMPANY_EMPLOYEE => __('filament.users.types.company_employee'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function userStatusOptions(): array
    {
        return [
            UserStatusEnum::ACTIVE => __('filament.users.statuses.ACTIVE'),
            UserStatusEnum::PENDING => __('filament.users.statuses.PENDING'),
            UserStatusEnum::SUSPENDED => __('filament.users.statuses.SUSPENDED'),
            UserStatusEnum::REJECTED => __('filament.users.statuses.REJECTED'),
        ];
    }

    private static function translateRole(?string $slug): string
    {
        if (blank($slug)) {
            return '';
        }

        $key = 'filament.users.roles.' . $slug;
        $translated = __($key);

        return $translated === $key ? $slug : $translated;
    }
}
