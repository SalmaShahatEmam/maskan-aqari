<?php

namespace App\Filament\Resources;

use App\Enum\IdentityTypeEnum;
use App\Enum\ProviderApprovalStatusEnum;
use App\Enum\PublicIdentityTypeEnum;
use App\Enum\UserStatusEnum;
use App\Filament\Resources\BrokerResource\Pages;
use App\Filament\Resources\BrokerResource\RelationManagers;
use App\Filament\Support\MaskanAvatarProvider;
use App\Models\Broker;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class BrokerResource extends Resource
{
    protected static ?string $model = Broker::class;

    protected static ?string $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $navigationGroup = 'accounts';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.brokers');
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'وسيط عقاري' : 'Broker';
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.nav.brokers');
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
                            ->view('filament.brokers.profile-overview'),
                    ]),

                Infolists\Components\Section::make($isAr ? 'بيانات التواصل والهوية' : 'Contact & Identity Details')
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
                            ->state(fn (Broker $record): ?string => filled($record->mobile)
                                ? trim(($record->country_code ? $record->country_code . ' ' : '') . $record->mobile)
                                : null)
                            ->extraAttributes(['dir' => 'ltr', 'class' => 'maskan-phone'])
                            ->copyable()
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('whatsapp')
                            ->label($isAr ? 'رقم الواتساب' : 'WhatsApp')
                            ->icon('heroicon-m-chat-bubble-left-right')
                            ->state(fn (Broker $record): ?string => filled($record->whatsapp)
                                ? trim(($record->whatsapp_country_code ? $record->whatsapp_country_code . ' ' : '') . $record->whatsapp)
                                : null)
                            ->extraAttributes(['dir' => 'ltr', 'class' => 'maskan-phone'])
                            ->url(function (Broker $record): ?string {
                                if (blank($record->whatsapp)) {
                                    return null;
                                }

                                $digits = preg_replace('/\D+/', '', ($record->whatsapp_country_code ?? '') . $record->whatsapp);

                                return filled($digits) ? "https://wa.me/{$digits}" : null;
                            }, shouldOpenInNewTab: true)
                            ->color('success')
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('display_name')
                            ->label($isAr ? 'الاسم المعروض' : 'Display Name')
                            ->icon('heroicon-m-tag')
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('public_identity_type')
                            ->label($isAr ? 'الهوية الظاهرة' : 'Public Identity')
                            ->badge()
                            ->color('info')
                            ->formatStateUsing(fn ($state): string => self::publicIdentityLabel($state))
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('identity_type')
                            ->label($isAr ? 'نوع إثبات الهوية' : 'Identity Type')
                            ->badge()
                            ->color('primary')
                            ->formatStateUsing(fn ($state): string => self::identityTypeLabel($state))
                            ->placeholder('—'),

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

                        Infolists\Components\TextEntry::make('created_at')
                            ->label($isAr ? 'تاريخ التسجيل' : 'Registered At')
                            ->dateTime()
                            ->placeholder('—'),
                    ]),

                Infolists\Components\Section::make($isAr ? 'بيانات حساب المستخدم' : 'User Account')
                    ->icon('heroicon-o-user-circle')
                    ->headerActions([
                        Infolists\Components\Actions\Action::make('viewUser')
                            ->label($isAr ? 'فتح ملف المستخدم' : 'View User Profile')
                            ->icon('heroicon-m-arrow-top-right-on-square')
                            ->color('gray')
                            ->visible(fn (Broker $record): bool => filled($record->user_id))
                            ->url(fn (Broker $record): string => UserResource::getUrl('view', ['record' => $record->user_id])),
                    ])
                    ->columns(4)
                    ->schema([
                        Infolists\Components\TextEntry::make('user.name')
                            ->label($isAr ? 'اسم الحساب' : 'Account Name')
                            ->state(fn (Broker $record): string => (string) ($record->user?->name ?: $record->name ?: '—')),

                        Infolists\Components\TextEntry::make('user.email')
                            ->label($isAr ? 'بريد الحساب' : 'Account Email')
                            ->icon('heroicon-m-envelope')
                            ->copyable()
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('user.mobile')
                            ->label($isAr ? 'جوال الحساب' : 'Account Mobile')
                            ->icon('heroicon-m-phone')
                            ->extraAttributes(['dir' => 'ltr', 'class' => 'maskan-phone'])
                            ->copyable()
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('user.status')
                            ->label($isAr ? 'حالة الحساب' : 'Account Status')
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
                            ->view('filament.brokers.documents-gallery'),
                    ]),
            ]);
    }

    public static function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Section::make($isAr ? 'بيانات الوسيط' : 'Broker Details')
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

                Forms\Components\Section::make($isAr ? 'الهوية العامة والحالة' : 'Public Identity & Status')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('identity_type')
                            ->label($isAr ? 'نوع الهوية' : 'Identity Type')
                            ->options([
                                IdentityTypeEnum::NATIONAL_ID->value => $isAr ? 'بطاقة رقم قومي' : 'National ID',
                                IdentityTypeEnum::PASSPORT->value => $isAr ? 'جواز سفر' : 'Passport',
                            ])
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('public_identity_type')
                            ->label($isAr ? 'الهوية الظاهرة' : 'Public Identity Type')
                            ->options([
                                PublicIdentityTypeEnum::REAL->value => $isAr ? 'الاسم الحقيقي' : 'Real Name',
                                PublicIdentityTypeEnum::BRAND->value => $isAr ? 'علامة تجارية' : 'Brand',
                            ])
                            ->required()
                            ->live()
                            ->native(false),
                        Forms\Components\TextInput::make('display_name')
                            ->label($isAr ? 'الاسم المعروض' : 'Display Name')
                            ->nullable()
                            ->maxLength(190),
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
            ->recordUrl(fn (Broker $record): string => self::getUrl('view', ['record' => $record]))
            ->searchPlaceholder($isAr ? 'ابحث باسم الوسيط، البريد، أو الجوال...' : 'Search by broker, email, or mobile...')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\ImageColumn::make('public_logo_url')
                    ->label($isAr ? 'الشعار' : 'Logo')
                    ->state(fn (Broker $record): string => $record->public_logo_url ?: MaskanAvatarProvider::monogramDataUri($record->name))
                    ->circular()
                    ->size(40),
                Tables\Columns\TextColumn::make('name')
                    ->label($isAr ? 'الاسم' : 'Name')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),
                Tables\Columns\TextColumn::make('display_name')
                    ->label($isAr ? 'الاسم المعروض' : 'Display Name')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('user.email')
                    ->label($isAr ? 'حساب المستخدم' : 'User Email')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('mobile')
                    ->label($isAr ? 'رقم الجوال' : 'Mobile')
                    ->formatStateUsing(fn (?string $state, Broker $record): string => filled($state)
                        ? trim(($record->country_code ? $record->country_code . ' ' : '') . $state)
                        : '—')
                    ->extraAttributes(['dir' => 'ltr', 'class' => 'maskan-phone'])
                    ->searchable(),
                Tables\Columns\TextColumn::make('public_identity_type')
                    ->label($isAr ? 'الهوية الظاهرة' : 'Public Identity')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state instanceof PublicIdentityTypeEnum ? $state->value : $state) {
                        PublicIdentityTypeEnum::REAL->value => $isAr ? 'حقيقي' : 'Real',
                        PublicIdentityTypeEnum::BRAND->value => $isAr ? 'براند' : 'Brand',
                        default => (string) ($state instanceof PublicIdentityTypeEnum ? $state->value : $state),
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
                Tables\Filters\SelectFilter::make('public_identity_type')
                    ->label($isAr ? 'الهوية الظاهرة' : 'Public Identity')
                    ->options([
                        PublicIdentityTypeEnum::REAL->value => $isAr ? 'حقيقي' : 'Real',
                        PublicIdentityTypeEnum::BRAND->value => $isAr ? 'براند' : 'Brand',
                    ]),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label($isAr ? 'الحالة' : 'Active'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label($isAr ? 'عرض' : 'View'),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('approve')
                        ->label($isAr ? 'موافقة' : 'Approve')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (Broker $record): bool => $record->approval_status !== ProviderApprovalStatusEnum::ACCEPTED)
                        ->action(fn (Broker $record) => $record->update(['approval_status' => ProviderApprovalStatusEnum::ACCEPTED])),
                    Tables\Actions\Action::make('reject')
                        ->label($isAr ? 'رفض' : 'Reject')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn (Broker $record): bool => $record->approval_status !== ProviderApprovalStatusEnum::REJECTED)
                        ->action(fn (Broker $record) => $record->update(['approval_status' => ProviderApprovalStatusEnum::REJECTED])),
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
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['user', 'media'])
            ->withCount('properties')
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBrokers::route('/'),
            'create' => Pages\CreateBroker::route('/create'),
            'view' => Pages\ViewBroker::route('/{record}'),
            'edit' => Pages\EditBroker::route('/{record}/edit'),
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

    private static function publicIdentityLabel(mixed $state): string
    {
        $isAr = app()->getLocale() === 'ar';
        $value = $state instanceof PublicIdentityTypeEnum ? $state->value : (string) $state;

        return match ($value) {
            PublicIdentityTypeEnum::REAL->value => $isAr ? 'الاسم الحقيقي' : 'Real Name',
            PublicIdentityTypeEnum::BRAND->value => $isAr ? 'علامة تجارية' : 'Brand',
            default => $value ?: '—',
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
            ProviderApprovalStatusEnum::ACCEPTED => $isAr ? 'مقبول' : 'Accepted',
            ProviderApprovalStatusEnum::REJECTED => $isAr ? 'مرفوض' : 'Rejected',
        ];
    }
}
