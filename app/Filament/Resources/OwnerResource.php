<?php

namespace App\Filament\Resources;

use App\Enum\IdentityTypeEnum;
use App\Enum\ProviderApprovalStatusEnum;
use App\Filament\Resources\OwnerResource\Pages;
use App\Models\Owner;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class OwnerResource extends Resource
{
    protected static ?string $model = Owner::class;

    protected static ?string $navigationIcon = 'heroicon-o-home-modern';

    protected static ?string $navigationGroup = 'accounts';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'الملاك' : 'Owners';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'مالك' : 'Owner';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'الملاك' : 'Owners';
    }

    public static function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Section::make($isAr ? 'بيانات المالك' : 'Owner Details')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label($isAr ? 'حساب المستخدم' : 'User Account')
                            ->relationship('user', 'email')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\TextInput::make('name')
                            ->label($isAr ? 'الاسم الكامل' : 'Full Name')
                            ->required()
                            ->maxLength(190),
                        Forms\Components\TextInput::make('email')
                            ->label($isAr ? 'البريد الإلكتروني' : 'Email')
                            ->email()
                            ->nullable()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('mobile')
                            ->label($isAr ? 'رقم الجوال' : 'Mobile')
                            ->tel()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(20),
                        Forms\Components\TextInput::make('country_code')
                            ->label($isAr ? 'كود الدولة' : 'Country Code')
                            ->default('+20')
                            ->required()
                            ->maxLength(10),
                        Forms\Components\TextInput::make('whatsapp')
                            ->label($isAr ? 'رقم الواتساب' : 'WhatsApp')
                            ->tel()
                            ->required()
                            ->maxLength(20),
                        Forms\Components\TextInput::make('whatsapp_country_code')
                            ->label($isAr ? 'كود دولة الواتساب' : 'WhatsApp Country Code')
                            ->default('+20')
                            ->required()
                            ->maxLength(10),
                    ]),

                Forms\Components\Section::make($isAr ? 'الهوية والحالة' : 'Identity & Status')
                    ->columns(3)
                    ->schema([
                        Forms\Components\Select::make('identity_type')
                            ->label($isAr ? 'نوع الهوية' : 'Identity Type')
                            ->options([
                                IdentityTypeEnum::NATIONAL_ID->value => $isAr ? 'بطاقة رقم قومي' : 'National ID',
                                IdentityTypeEnum::PASSPORT->value => $isAr ? 'جواز سفر' : 'Passport',
                            ])
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('approval_status')
                            ->label($isAr ? 'حالة الموافقة' : 'Approval Status')
                            ->options(self::approvalStatusOptions())
                            ->default(ProviderApprovalStatusEnum::REVIEW)
                            ->required()
                            ->native(false),
                        Forms\Components\Toggle::make('is_active')
                            ->label($isAr ? 'مفعل' : 'Active')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        $isAr = app()->getLocale() === 'ar';

        return $table
            ->searchPlaceholder($isAr ? 'ابحث باسم المالك، البريد، أو الجوال...' : 'Search by owner, email, or mobile...')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label($isAr ? 'الاسم' : 'Name')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),
                Tables\Columns\TextColumn::make('user.email')
                    ->label($isAr ? 'حساب المستخدم' : 'User Email')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('mobile')
                    ->label($isAr ? 'رقم الجوال' : 'Mobile')
                    ->formatStateUsing(fn (?string $state, Owner $record): string => filled($state)
                        ? trim(($record->country_code ? $record->country_code . ' ' : '') . $state)
                        : '—')
                    ->extraAttributes(['dir' => 'ltr', 'class' => 'maskan-phone'])
                    ->searchable(),
                Tables\Columns\TextColumn::make('identity_type')
                    ->label($isAr ? 'نوع الهوية' : 'Identity')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state instanceof IdentityTypeEnum ? $state->value : $state) {
                        IdentityTypeEnum::NATIONAL_ID->value => $isAr ? 'رقم قومي' : 'National ID',
                        IdentityTypeEnum::PASSPORT->value => $isAr ? 'جواز سفر' : 'Passport',
                        default => (string) ($state instanceof IdentityTypeEnum ? $state->value : $state),
                    })
                    ->toggleable(),
                Tables\Columns\TextColumn::make('approval_status')
                    ->label($isAr ? 'حالة الموافقة' : 'Approval')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => self::approvalStatusOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        ProviderApprovalStatusEnum::ACCEPTED => 'success',
                        ProviderApprovalStatusEnum::REVIEW => 'warning',
                        ProviderApprovalStatusEnum::REJECTED => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label($isAr ? 'مفعل' : 'Active')
                    ->sortable(),
                Tables\Columns\TextColumn::make('properties_count')
                    ->label($isAr ? 'العقارات' : 'Properties')
                    ->counts('properties')
                    ->badge()
                    ->color(fn ($state): string => ((int) $state) > 0 ? 'primary' : 'gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label($isAr ? 'تاريخ الإنشاء' : 'Created At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('approval_status')
                    ->label($isAr ? 'حالة الموافقة' : 'Approval Status')
                    ->options(self::approvalStatusOptions()),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label($isAr ? 'الحالة' : 'Active'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label($isAr ? 'موافقة' : 'Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Owner $record): bool => $record->approval_status !== ProviderApprovalStatusEnum::ACCEPTED)
                    ->action(fn (Owner $record) => $record->update(['approval_status' => ProviderApprovalStatusEnum::ACCEPTED])),
                Tables\Actions\Action::make('reject')
                    ->label($isAr ? 'رفض' : 'Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Owner $record): bool => $record->approval_status !== ProviderApprovalStatusEnum::REJECTED)
                    ->action(fn (Owner $record) => $record->update(['approval_status' => ProviderApprovalStatusEnum::REJECTED])),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['user'])
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOwners::route('/'),
            'create' => Pages\CreateOwner::route('/create'),
            'edit' => Pages\EditOwner::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function approvalStatusOptions(): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            ProviderApprovalStatusEnum::REVIEW => $isAr ? 'قيد المراجعة' : 'Review',
            ProviderApprovalStatusEnum::ACCEPTED => $isAr ? 'مقبول' : 'Accepted',
            ProviderApprovalStatusEnum::REJECTED => $isAr ? 'مرفوض' : 'Rejected',
        ];
    }
}
