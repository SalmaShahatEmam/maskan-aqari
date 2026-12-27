<?php

namespace App\Filament\Resources;

use App\Enum\IdentityTypeEnum;
use App\Enum\ProviderApprovalStatusEnum;
use App\Filament\Resources\CompanyResource\Pages;
use App\Models\Company;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.companies');
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'شركة' : 'Company';
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.nav.companies');
    }

    public static function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Section::make($isAr ? 'بيانات الشركة' : 'Company Details')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('owner_id')
                            ->label($isAr ? 'مالك الحساب' : 'Account Owner')
                            ->relationship('owner', 'email')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\TextInput::make('name')
                            ->label($isAr ? 'اسم الشركة' : 'Company Name')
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
                        Forms\Components\TextInput::make('address')
                            ->label($isAr ? 'العنوان' : 'Address')
                            ->nullable()
                            ->maxLength(255),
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
                            ->label($isAr ? 'مفعلة' : 'Active')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        $isAr = app()->getLocale() === 'ar';

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label($isAr ? 'اسم الشركة' : 'Company Name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('owner.email')
                    ->label($isAr ? 'مالك الحساب' : 'Owner Email')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('mobile')
                    ->label($isAr ? 'رقم الجوال' : 'Mobile')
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
                    ->label($isAr ? 'مفعلة' : 'Active')
                    ->sortable(),
                Tables\Columns\TextColumn::make('properties_count')
                    ->label($isAr ? 'العقارات' : 'Properties')
                    ->counts('properties')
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
                    ->visible(fn (Company $record): bool => $record->approval_status !== ProviderApprovalStatusEnum::ACCEPTED)
                    ->action(fn (Company $record) => $record->update(['approval_status' => ProviderApprovalStatusEnum::ACCEPTED])),
                Tables\Actions\Action::make('reject')
                    ->label($isAr ? 'رفض' : 'Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Company $record): bool => $record->approval_status !== ProviderApprovalStatusEnum::REJECTED)
                    ->action(fn (Company $record) => $record->update(['approval_status' => ProviderApprovalStatusEnum::REJECTED])),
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
            ->with(['owner'])
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompanies::route('/'),
            'create' => Pages\CreateCompany::route('/create'),
            'edit' => Pages\EditCompany::route('/{record}/edit'),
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
            ProviderApprovalStatusEnum::ACCEPTED => $isAr ? 'مقبولة' : 'Accepted',
            ProviderApprovalStatusEnum::REJECTED => $isAr ? 'مرفوضة' : 'Rejected',
        ];
    }
}
