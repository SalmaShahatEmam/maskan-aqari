<?php

namespace App\Filament\Resources;

use App\Enum\IdentityTypeEnum;
use App\Enum\ProviderApprovalStatusEnum;
use App\Enum\UserStatusEnum;
use App\Filament\Resources\CompanyResource\Pages;
use App\Filament\Resources\CompanyResource\RelationManagers;
use App\Filament\Support\MaskanAvatarProvider;
use App\Models\Company;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'accounts';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @var array<int, string>
     */
    public const MEDIA_COLLECTIONS = [
        'logo',
        'commercial_register',
        'tax_card',
        'identity_proof',
        'identity_front',
        'identity_back',
        'passport',
    ];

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

    public static function infolist(Infolist $infolist): Infolist
    {
        $isAr = app()->getLocale() === 'ar';

        return $infolist
            ->schema([
                Infolists\Components\Section::make()
                    ->schema([
                        Infolists\Components\ViewEntry::make('profile_overview')
                            ->hiddenLabel()
                            ->view('filament.companies.profile-overview'),
                    ]),

                Infolists\Components\Section::make($isAr ? 'بيانات التواصل والموقع' : 'Contact & Location Details')
                    ->icon('heroicon-o-identification')
                    ->columns(3)
                    ->schema([
                        Infolists\Components\TextEntry::make('email')
                            ->label($isAr ? 'البريد الإلكتروني' : 'Email')
                            ->icon('heroicon-m-envelope')
                            ->copyable()
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('mobile')
                            ->label($isAr ? 'رقم الجوال' : 'Mobile')
                            ->icon('heroicon-m-phone')
                            ->state(fn (Company $record): ?string => filled($record->mobile)
                                ? trim(($record->country_code ? $record->country_code . ' ' : '') . $record->mobile)
                                : null)
                            ->extraAttributes(['dir' => 'ltr', 'class' => 'maskan-phone'])
                            ->copyable()
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('whatsapp')
                            ->label($isAr ? 'رقم الواتساب' : 'WhatsApp')
                            ->icon('heroicon-m-chat-bubble-left-right')
                            ->state(fn (Company $record): ?string => filled($record->whatsapp)
                                ? trim(($record->whatsapp_country_code ? $record->whatsapp_country_code . ' ' : '') . $record->whatsapp)
                                : null)
                            ->extraAttributes(['dir' => 'ltr', 'class' => 'maskan-phone'])
                            ->url(function (Company $record): ?string {
                                if (blank($record->whatsapp)) {
                                    return null;
                                }

                                $digits = preg_replace('/\D+/', '', ($record->whatsapp_country_code ?? '') . $record->whatsapp);

                                return filled($digits) ? "https://wa.me/{$digits}" : null;
                            }, shouldOpenInNewTab: true)
                            ->color('success')
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('city.name')
                            ->label($isAr ? 'المدينة' : 'City')
                            ->icon('heroicon-m-map-pin')
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('location.name')
                            ->label($isAr ? 'المنطقة' : 'Area / Location')
                            ->icon('heroicon-m-map')
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('address')
                            ->label($isAr ? 'العنوان التفصيلي' : 'Address')
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('identity_type')
                            ->label($isAr ? 'نوع إثبات الهوية' : 'Identity Type')
                            ->badge()
                            ->color('info')
                            ->formatStateUsing(fn ($state): string => self::identityTypeLabel($state))
                            ->placeholder($isAr ? 'غير محدد (سجل تجاري / بطاقة ضريبية)' : 'Not specified'),

                        Infolists\Components\TextEntry::make('approval_status')
                            ->label($isAr ? 'حالة الموافقة' : 'Approval Status')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => self::approvalStatusOptions()[$state] ?? (string) $state)
                            ->color(fn (?string $state): string => match ($state) {
                                ProviderApprovalStatusEnum::ACCEPTED => 'success',
                                ProviderApprovalStatusEnum::REVIEW => 'warning',
                                ProviderApprovalStatusEnum::REJECTED => 'danger',
                                default => 'gray',
                            }),

                        Infolists\Components\IconEntry::make('is_active')
                            ->label($isAr ? 'حالة التفعيل' : 'Active')
                            ->boolean(),
                    ]),

                Infolists\Components\Section::make($isAr ? 'بيانات مالك الحساب' : 'Account Owner')
                    ->icon('heroicon-o-user-circle')
                    ->headerActions([
                        Infolists\Components\Actions\Action::make('viewOwner')
                            ->label($isAr ? 'فتح ملف المالك' : 'View Owner Profile')
                            ->icon('heroicon-m-arrow-top-right-on-square')
                            ->color('gray')
                            ->visible(fn (Company $record): bool => filled($record->owner_id))
                            ->url(fn (Company $record): string => UserResource::getUrl('view', ['record' => $record->owner_id])),
                    ])
                    ->columns(4)
                    ->schema([
                        Infolists\Components\TextEntry::make('owner.name')
                            ->label($isAr ? 'اسم المالك' : 'Owner Name')
                            ->state(fn (Company $record): string => (string) ($record->owner?->name ?: $record->name ?: '—')),

                        Infolists\Components\TextEntry::make('owner.email')
                            ->label($isAr ? 'بريد المالك' : 'Owner Email')
                            ->icon('heroicon-m-envelope')
                            ->copyable()
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('owner.mobile')
                            ->label($isAr ? 'جوال المالك' : 'Owner Mobile')
                            ->icon('heroicon-m-phone')
                            ->extraAttributes(['dir' => 'ltr', 'class' => 'maskan-phone'])
                            ->copyable()
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('owner.status')
                            ->label($isAr ? 'حالة حساب المالك' : 'Owner Status')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                UserStatusEnum::ACTIVE => $isAr ? 'نشط' : 'Active',
                                UserStatusEnum::PENDING => $isAr ? 'قيد الانتظار' : 'Pending',
                                UserStatusEnum::SUSPENDED => $isAr ? 'موقوف' : 'Suspended',
                                UserStatusEnum::REJECTED => $isAr ? 'مرفوض' : 'Rejected',
                                default => (string) ($state ?: '—'),
                            })
                            ->color(fn (?string $state): string => match ($state) {
                                UserStatusEnum::ACTIVE => 'success',
                                UserStatusEnum::PENDING => 'warning',
                                UserStatusEnum::SUSPENDED, UserStatusEnum::REJECTED => 'danger',
                                default => 'gray',
                            }),
                    ]),

                Infolists\Components\Section::make($isAr ? 'الصور والمستندات الرسمية' : 'Images & Official Documents')
                    ->description($isAr
                        ? 'اضغط على أي صورة أو مستند لفتحه بالحجم الكامل في نافذة جديدة.'
                        : 'Click any image or document to open it full size in a new tab.')
                    ->icon('heroicon-o-document-check')
                    ->schema([
                        Infolists\Components\ViewEntry::make('documents_gallery')
                            ->hiddenLabel()
                            ->view('filament.companies.documents-gallery'),
                    ]),
            ]);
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
                        Forms\Components\Select::make('city_id')
                            ->label($isAr ? 'المدينة' : 'City')
                            ->relationship('city', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record): string => (string) ($record->name ?? $record->id))
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\Select::make('location_id')
                            ->label($isAr ? 'المنطقة' : 'Location')
                            ->relationship('location', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record): string => (string) ($record->name ?? $record->id))
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\TextInput::make('address')
                            ->label($isAr ? 'العنوان' : 'Address')
                            ->nullable()
                            ->maxLength(255)
                            ->columnSpanFull(),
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
                            ->nullable()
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

                Forms\Components\Section::make($isAr ? 'الصور والمستندات الرسمية' : 'Images & Official Documents')
                    ->description($isAr
                        ? 'ارفع الملفات الجديدة لاستبدال الملفات الحالية داخل مكتبة الوسائط (media).'
                        : 'Upload files to add or replace existing company documents in Media Library.')
                    ->columns(2)
                    ->collapsible()
                    ->schema([
                        Forms\Components\FileUpload::make('logo')
                            ->label($isAr ? 'شعار الشركة' : 'Company Logo')
                            ->image()
                            ->maxSize(5120)
                            ->storeFiles(false),
                        Forms\Components\FileUpload::make('commercial_register')
                            ->label($isAr ? 'السجل التجاري' : 'Commercial Register')
                            ->acceptedFileTypes(['image/*', 'application/pdf'])
                            ->maxSize(10240)
                            ->storeFiles(false),
                        Forms\Components\FileUpload::make('tax_card')
                            ->label($isAr ? 'البطاقة الضريبية' : 'Tax Card')
                            ->acceptedFileTypes(['image/*', 'application/pdf'])
                            ->maxSize(10240)
                            ->storeFiles(false),
                        Forms\Components\FileUpload::make('identity_front')
                            ->label($isAr ? 'بطاقة الهوية (أمام)' : 'National ID (Front)')
                            ->acceptedFileTypes(['image/*', 'application/pdf'])
                            ->maxSize(5120)
                            ->storeFiles(false),
                        Forms\Components\FileUpload::make('identity_back')
                            ->label($isAr ? 'بطاقة الهوية (خلف)' : 'National ID (Back)')
                            ->acceptedFileTypes(['image/*', 'application/pdf'])
                            ->maxSize(5120)
                            ->storeFiles(false),
                        Forms\Components\FileUpload::make('passport')
                            ->label($isAr ? 'جواز السفر' : 'Passport')
                            ->acceptedFileTypes(['image/*', 'application/pdf'])
                            ->maxSize(5120)
                            ->storeFiles(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        $isAr = app()->getLocale() === 'ar';

        return $table
            ->recordUrl(fn (Company $record): string => self::getUrl('view', ['record' => $record]))
            ->searchPlaceholder($isAr ? 'ابحث باسم الشركة، البريد، أو الجوال...' : 'Search by company, email, or mobile...')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\ImageColumn::make('logo_url')
                    ->label($isAr ? 'الشعار' : 'Logo')
                    ->state(fn (Company $record): string => $record->logo_url ?: MaskanAvatarProvider::monogramDataUri($record->name))
                    ->circular()
                    ->size(40),
                Tables\Columns\TextColumn::make('name')
                    ->label($isAr ? 'اسم الشركة' : 'Company Name')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->description(fn (Company $record): ?string => $record->owner?->email),
                Tables\Columns\TextColumn::make('mobile')
                    ->label($isAr ? 'الجوال' : 'Mobile')
                    ->formatStateUsing(fn (?string $state, Company $record): string => filled($state)
                        ? trim(($record->country_code ? $record->country_code . ' ' : '') . $state)
                        : '—')
                    ->extraAttributes(['dir' => 'ltr', 'class' => 'maskan-phone'])
                    ->searchable(),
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
                Tables\Columns\TextColumn::make('company_employees_count')
                    ->label($isAr ? 'الموظفون' : 'Employees')
                    ->badge()
                    ->color(fn ($state): string => ((int) $state) > 0 ? 'info' : 'gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('published_properties_count')
                    ->label($isAr ? 'العقارات' : 'Properties')
                    ->badge()
                    ->color(fn ($state): string => ((int) $state) > 0 ? 'primary' : 'gray')
                    ->url(fn (Company $record): string => PropertyResource::getUrl('index', [
                        'tableFilters' => [
                            'company' => ['value' => $record->getKey()],
                        ],
                    ]))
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
                Tables\Actions\ViewAction::make()
                    ->label($isAr ? 'عرض' : 'View'),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('viewProperties')
                        ->label($isAr ? 'عقارات الشركة' : 'Company Properties')
                        ->icon('heroicon-o-building-office')
                        ->color('info')
                        ->url(fn (Company $record): string => PropertyResource::getUrl('index', [
                            'tableFilters' => [
                                'company' => ['value' => $record->getKey()],
                            ],
                        ])),
                    Tables\Actions\Action::make('approve')
                        ->label($isAr ? 'موافقة' : 'Approve')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (Company $record): bool => $record->approval_status !== ProviderApprovalStatusEnum::ACCEPTED)
                        ->action(function (Company $record) use ($isAr): void {
                            $record->update(['approval_status' => ProviderApprovalStatusEnum::ACCEPTED]);

                            Notification::make()
                                ->title($isAr ? 'تمت الموافقة على الشركة' : 'Company approved')
                                ->success()
                                ->send();
                        }),
                    Tables\Actions\Action::make('reject')
                        ->label($isAr ? 'رفض' : 'Reject')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn (Company $record): bool => $record->approval_status !== ProviderApprovalStatusEnum::REJECTED)
                        ->action(function (Company $record) use ($isAr): void {
                            $record->update(['approval_status' => ProviderApprovalStatusEnum::REJECTED]);

                            Notification::make()
                                ->title($isAr ? 'تم رفض الشركة' : 'Company rejected')
                                ->danger()
                                ->send();
                        }),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PropertiesRelationManager::class,
            RelationManagers\EmployeesRelationManager::class,
            RelationManagers\CommissionPlansRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['owner', 'city', 'location', 'media'])
            ->withCount(['publishedProperties', 'companyEmployees', 'commissionPlans'])
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompanies::route('/'),
            'create' => Pages\CreateCompany::route('/create'),
            'view' => Pages\ViewCompany::route('/{record}'),
            'edit' => Pages\EditCompany::route('/{record}/edit'),
        ];
    }

    private static function identityTypeLabel(mixed $state): string
    {
        $isAr = app()->getLocale() === 'ar';
        $value = $state instanceof IdentityTypeEnum ? $state->value : (string) $state;

        return match ($value) {
            IdentityTypeEnum::NATIONAL_ID->value => $isAr ? 'بطاقة رقم قومي' : 'National ID',
            IdentityTypeEnum::PASSPORT->value => $isAr ? 'جواز سفر' : 'Passport',
            default => $value ?: ($isAr ? 'غير محدد' : 'Not specified'),
        };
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
