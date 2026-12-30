<?php

namespace App\Filament\Resources;

use App\Enum\AvailabilityTypeEnum;
use App\Enum\FinishingTypeEnum;
use App\Enum\PropertyStatusEnum;
use App\Enum\PropertyTypeEnum;
use App\Filament\Resources\PropertyResource\Pages;
use App\Filament\Support\MaskanAvatarProvider;
use App\Models\Amenity;
use App\Models\Broker;
use App\Models\City;
use App\Models\Company;
use App\Models\Owner;
use App\Models\Property;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PropertyResource extends Resource
{
    protected static ?string $model = Property::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $navigationGroup = 'properties';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'العقارات' : 'Properties';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'عقار' : 'Property';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'العقارات' : 'Properties';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'district', 'compound_name'];
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        $isAr = app()->getLocale() === 'ar';

        return $infolist
            ->schema([
                Infolists\Components\Section::make()
                    ->schema([
                        Infolists\Components\ViewEntry::make('overview')
                            ->hiddenLabel()
                            ->view('filament.properties.overview'),
                    ]),

                Infolists\Components\Section::make($isAr ? 'صور العقار' : 'Property Images')
                    ->icon('heroicon-o-photo')
                    ->schema([
                        Infolists\Components\ViewEntry::make('gallery_view')
                            ->hiddenLabel()
                            ->view('filament.properties.gallery'),
                    ]),

                Infolists\Components\Section::make($isAr ? 'الموقع والمعلن' : 'Location & Publisher')
                    ->icon('heroicon-o-map-pin')
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 4])
                    ->schema([
                        Infolists\Components\TextEntry::make('publisher_display')
                            ->label($isAr ? 'المعلن' : 'Publisher')
                            ->state(fn (Property $record): string => self::formatPublisher($record))
                            ->badge()
                            ->color('info'),
                        Infolists\Components\TextEntry::make('city.name')
                            ->label($isAr ? 'المدينة' : 'City')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('location.name')
                            ->label($isAr ? 'المنطقة' : 'Area')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('district')
                            ->label($isAr ? 'الحي' : 'District')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('compound_name')
                            ->label($isAr ? 'الكمبوند' : 'Compound')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('property_code')
                            ->label($isAr ? 'كود العقار' : 'Property Code')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('building_number')
                            ->label($isAr ? 'رقم المبنى' : 'Building No.')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('door_password')
                            ->label($isAr ? 'كلمة سر الباب' : 'Door Password')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('address')
                            ->label($isAr ? 'العنوان' : 'Address')
                            ->columnSpan(['default' => 1, 'sm' => 2])
                            ->placeholder('—'),
                    ]),

                Infolists\Components\Section::make($isAr ? 'المواصفات والأسعار' : 'Specs & Pricing')
                    ->icon('heroicon-o-currency-dollar')
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 4])
                    ->schema([
                        Infolists\Components\TextEntry::make('property_type')
                            ->label($isAr ? 'نوع العقار' : 'Property Type')
                            ->badge()
                            ->color('primary')
                            ->formatStateUsing(fn ($state) => self::propertyTypeOptions()[$state instanceof PropertyTypeEnum ? $state->value : $state] ?? (string) $state),
                        Infolists\Components\TextEntry::make('finishing_type')
                            ->label($isAr ? 'التشطيب' : 'Finishing')
                            ->formatStateUsing(fn ($state) => self::finishingTypeOptions()[$state instanceof FinishingTypeEnum ? $state->value : $state] ?? '—')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('availability_type')
                            ->label($isAr ? 'نوع الإتاحة' : 'Availability')
                            ->badge()
                            ->color('success')
                            ->formatStateUsing(fn ($state) => self::availabilityTypeOptions()[$state instanceof AvailabilityTypeEnum ? $state->value : $state] ?? '—'),
                        Infolists\Components\TextEntry::make('floor')
                            ->label($isAr ? 'الدور' : 'Floor')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('weekly_price')
                            ->label($isAr ? 'السعر الأسبوعي' : 'Weekly Price')
                            ->state(fn (Property $record): string => filled($record->weekly_price)
                                ? number_format((float) $record->weekly_price, 0) . ' ' . ($record->currency ?: 'EGP')
                                : '—'),
                        Infolists\Components\TextEntry::make('monthly_price')
                            ->label($isAr ? 'السعر الشهري' : 'Monthly Price')
                            ->state(fn (Property $record): string => filled($record->monthly_price)
                                ? number_format((float) $record->monthly_price, 0) . ' ' . ($record->currency ?: 'EGP')
                                : '—'),
                        Infolists\Components\TextEntry::make('yearly_price')
                            ->label($isAr ? 'السعر السنوي' : 'Yearly Price')
                            ->state(fn (Property $record): string => filled($record->yearly_price)
                                ? number_format((float) $record->yearly_price, 0) . ' ' . ($record->currency ?: 'EGP')
                                : '—'),
                        Infolists\Components\TextEntry::make('reception_rooms')
                            ->label($isAr ? 'الاستقبال' : 'Reception')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('description')
                            ->label($isAr ? 'الوصف' : 'Description')
                            ->columnSpanFull()
                            ->placeholder('—'),
                    ]),
            ]);
    }

    public static function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Tabs::make('property_tabs')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        Forms\Components\Tabs\Tab::make($isAr ? 'البيانات الأساسية' : 'Basic Info')
                            ->icon('heroicon-o-information-circle')
                            ->columns(['default' => 1, 'md' => 2])
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label($isAr ? 'عنوان العقار' : 'Title')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('property_code')
                                    ->label($isAr ? 'كود العقار' : 'Property Code')
                                    ->nullable()
                                    ->maxLength(100),
                                Forms\Components\Select::make('property_type')
                                    ->label($isAr ? 'نوع العقار' : 'Property Type')
                                    ->options(self::propertyTypeOptions())
                                    ->required()
                                    ->native(false),
                                Forms\Components\Select::make('publisher_type')
                                    ->label($isAr ? 'نوع المعلن' : 'Publisher Type')
                                    ->options([
                                        'Company' => $isAr ? 'شركة' : 'Company',
                                        'Broker' => $isAr ? 'وسيط عقاري' : 'Broker',
                                        'Owner' => $isAr ? 'مالك' : 'Owner',
                                    ])
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(fn (Forms\Set $set) => $set('publisher_id', null))
                                    ->native(false),
                                Forms\Components\Select::make('publisher_id')
                                    ->label($isAr ? 'المعلن' : 'Publisher')
                                    ->options(function (Forms\Get $get): array {
                                        return match ($get('publisher_type')) {
                                            'Company', Company::class => Company::query()->orderBy('name')->pluck('name', 'id')->all(),
                                            'Broker', Broker::class => Broker::query()->orderBy('name')->pluck('name', 'id')->all(),
                                            'Owner', Owner::class => Owner::query()->orderBy('name')->pluck('name', 'id')->all(),
                                            default => [],
                                        };
                                    })
                                    ->searchable()
                                    ->required()
                                    ->native(false),
                                Forms\Components\Textarea::make('description')
                                    ->label($isAr ? 'الوصف' : 'Description')
                                    ->rows(4)
                                    ->columnSpanFull()
                                    ->nullable(),
                            ]),

                        Forms\Components\Tabs\Tab::make($isAr ? 'الموقع' : 'Location')
                            ->icon('heroicon-o-map-pin')
                            ->columns(['default' => 1, 'md' => 2, 'lg' => 3])
                            ->schema([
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
                                Forms\Components\TextInput::make('district')
                                    ->label($isAr ? 'الحي' : 'District')
                                    ->required()
                                    ->maxLength(190),
                                Forms\Components\Select::make('compound_id')
                                    ->label($isAr ? 'الكمبوند (من القائمة)' : 'Compound')
                                    ->relationship('compound', 'id')
                                    ->getOptionLabelFromRecordUsing(fn ($record): string => (string) ($record->name ?? $record->id))
                                    ->searchable()
                                    ->preload()
                                    ->nullable(),
                                Forms\Components\TextInput::make('compound_name')
                                    ->label($isAr ? 'اسم الكمبوند' : 'Compound Name')
                                    ->nullable()
                                    ->maxLength(190),
                                Forms\Components\TextInput::make('building_number')
                                    ->label($isAr ? 'رقم المبنى' : 'Building Number')
                                    ->nullable()
                                    ->maxLength(100),
                                Forms\Components\TextInput::make('door_password')
                                    ->label($isAr ? 'كلمة سر الباب' : 'Door Password')
                                    ->nullable()
                                    ->maxLength(100),
                                Forms\Components\TextInput::make('address')
                                    ->label($isAr ? 'العنوان' : 'Address')
                                    ->nullable()
                                    ->maxLength(255),
                            ]),

                        Forms\Components\Tabs\Tab::make($isAr ? 'المواصفات والمميزات' : 'Specs & Amenities')
                            ->icon('heroicon-o-squares-2x2')
                            ->columns(['default' => 1, 'md' => 2, 'lg' => 3])
                            ->schema([
                                Forms\Components\TextInput::make('area_size')
                                    ->label($isAr ? 'المساحة (م²)' : 'Area Size (sqm)')
                                    ->numeric()
                                    ->required()
                                    ->minValue(1),
                                Forms\Components\TextInput::make('bedrooms')
                                    ->label($isAr ? 'غرف النوم' : 'Bedrooms')
                                    ->numeric()
                                    ->required()
                                    ->minValue(0),
                                Forms\Components\TextInput::make('bathrooms')
                                    ->label($isAr ? 'الحمامات' : 'Bathrooms')
                                    ->numeric()
                                    ->required()
                                    ->minValue(0),
                                Forms\Components\TextInput::make('reception_rooms')
                                    ->label($isAr ? 'غرف الاستقبال' : 'Reception Rooms')
                                    ->numeric()
                                    ->nullable()
                                    ->minValue(0),
                                Forms\Components\TextInput::make('floor')
                                    ->label($isAr ? 'الدور' : 'Floor')
                                    ->numeric()
                                    ->nullable(),
                                Forms\Components\Select::make('finishing_type')
                                    ->label($isAr ? 'نوع التشطيب' : 'Finishing Type')
                                    ->options(self::finishingTypeOptions())
                                    ->nullable()
                                    ->native(false),
                                Forms\Components\Select::make('amenities')
                                    ->label($isAr ? 'المميزات' : 'Amenities')
                                    ->relationship('amenities', 'id')
                                    ->getOptionLabelFromRecordUsing(fn (Amenity $record): string => (string) ($record->name ?? $record->id))
                                    ->multiple()
                                    ->preload()
                                    ->searchable()
                                    ->columnSpanFull(),
                            ]),

                        Forms\Components\Tabs\Tab::make($isAr ? 'الأسعار والإتاحة' : 'Pricing & Status')
                            ->icon('heroicon-o-currency-dollar')
                            ->columns(['default' => 1, 'md' => 2, 'lg' => 3])
                            ->schema([
                                Forms\Components\TextInput::make('weekly_price')
                                    ->label($isAr ? 'السعر الأسبوعي' : 'Weekly Price')
                                    ->numeric()
                                    ->nullable()
                                    ->minValue(0),
                                Forms\Components\TextInput::make('monthly_price')
                                    ->label($isAr ? 'السعر الشهري' : 'Monthly Price')
                                    ->numeric()
                                    ->nullable()
                                    ->minValue(0),
                                Forms\Components\TextInput::make('yearly_price')
                                    ->label($isAr ? 'السعر السنوي' : 'Yearly Price')
                                    ->numeric()
                                    ->nullable()
                                    ->minValue(0),
                                Forms\Components\TextInput::make('commission')
                                    ->label($isAr ? 'العمولة' : 'Commission')
                                    ->numeric()
                                    ->nullable()
                                    ->minValue(0),
                                Forms\Components\TextInput::make('currency')
                                    ->label($isAr ? 'العملة' : 'Currency')
                                    ->default('EGP')
                                    ->maxLength(10),
                                Forms\Components\Select::make('availability_type')
                                    ->label($isAr ? 'نوع الإتاحة' : 'Availability Type')
                                    ->options(self::availabilityTypeOptions())
                                    ->default(AvailabilityTypeEnum::AVAILABLE_NOW->value)
                                    ->native(false),
                                Forms\Components\DatePicker::make('available_from')
                                    ->label($isAr ? 'متاح من' : 'Available From')
                                    ->nullable(),
                                Forms\Components\DatePicker::make('available_to')
                                    ->label($isAr ? 'متاح حتى' : 'Available To')
                                    ->afterOrEqual('available_from')
                                    ->nullable(),
                                Forms\Components\Select::make('status')
                                    ->label($isAr ? 'الحالة' : 'Status')
                                    ->options(self::statusOptions())
                                    ->default(PropertyStatusEnum::PUBLISHED->value)
                                    ->required()
                                    ->native(false),
                                Forms\Components\Toggle::make('is_featured')
                                    ->label($isAr ? 'مميز' : 'Featured')
                                    ->default(false)
                                    ->inline(false),
                                Forms\Components\Toggle::make('is_active')
                                    ->label($isAr ? 'متاح / مفعل' : 'Active / Available')
                                    ->default(true)
                                    ->inline(false),
                            ]),

                        Forms\Components\Tabs\Tab::make($isAr ? 'الصور والوسائط' : 'Media & Gallery')
                            ->icon('heroicon-o-photo')
                            ->columns(['default' => 1, 'md' => 2])
                            ->schema([
                                Forms\Components\Placeholder::make('existing_media')
                                    ->label($isAr ? 'الصور المرفقة حالياً' : 'Current Images')
                                    ->visible(fn (?Property $record): bool => $record !== null && ($record->getFirstMedia('cover') || $record->getMedia('gallery')->isNotEmpty()))
                                    ->content(fn (?Property $record) => $record ? view('filament.properties.gallery', ['getRecord' => fn () => $record]) : null)
                                    ->columnSpanFull(),
                                Forms\Components\FileUpload::make('cover')
                                    ->label($isAr ? 'صورة الغلاف الرئيسية' : 'Cover Image')
                                    ->image()
                                    ->maxSize(8192)
                                    ->storeFiles(false),
                                Forms\Components\FileUpload::make('gallery')
                                    ->label($isAr ? 'صور إضافية للمعرض' : 'Gallery Images')
                                    ->image()
                                    ->multiple()
                                    ->maxFiles(12)
                                    ->maxSize(8192)
                                    ->storeFiles(false),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        $isAr = app()->getLocale() === 'ar';

        return $table
            ->recordUrl(fn (Property $record): string => self::getUrl('view', ['record' => $record]))
            ->searchPlaceholder($isAr ? 'ابحث بعنوان العقار، الحي، أو الكمبوند...' : 'Search by title, district, or compound...')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->color('gray')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\ImageColumn::make('cover_url')
                    ->label($isAr ? 'الصورة' : 'Cover')
                    ->state(fn (Property $record): string => $record->cover_url ?: MaskanAvatarProvider::propertyPlaceholderDataUri())
                    ->height(48)
                    ->width(68)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover']),
                Tables\Columns\TextColumn::make('title')
                    ->label($isAr ? 'العنوان' : 'Title')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->limit(34)
                    ->tooltip(fn (Property $record): string => (string) $record->title)
                    ->description(fn (Property $record): string => collect([
                        $record->district,
                        $record->city?->name,
                    ])->filter()->implode(' · ')),
                Tables\Columns\TextColumn::make('property_type')
                    ->label($isAr ? 'النوع' : 'Type')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn ($state) => self::propertyTypeOptions()[$state instanceof PropertyTypeEnum ? $state->value : $state] ?? (string) ($state instanceof PropertyTypeEnum ? $state->value : $state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('publisher_type')
                    ->label($isAr ? 'المعلن' : 'Publisher')
                    ->state(fn (Property $record): string => self::formatPublisher($record))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('monthly_price')
                    ->label($isAr ? 'السعر' : 'Price')
                    ->state(function (Property $record) use ($isAr): string {
                        $currency = $record->currency ?: 'EGP';
                        if (filled($record->monthly_price)) {
                            return number_format((float) $record->monthly_price, 0) . ' ' . $currency . ($isAr ? ' / شهر' : ' / mo');
                        }
                        if (filled($record->yearly_price)) {
                            return number_format((float) $record->yearly_price, 0) . ' ' . $currency . ($isAr ? ' / سنة' : ' / yr');
                        }
                        if (filled($record->weekly_price)) {
                            return number_format((float) $record->weekly_price, 0) . ' ' . $currency . ($isAr ? ' / أسبوع' : ' / wk');
                        }

                        return '—';
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label($isAr ? 'الحالة' : 'Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => self::statusOptions()[$state instanceof PropertyStatusEnum ? $state->value : $state] ?? (string) ($state instanceof PropertyStatusEnum ? $state->value : $state))
                    ->color(fn ($state): string => match ($state instanceof PropertyStatusEnum ? $state->value : $state) {
                        PropertyStatusEnum::PUBLISHED->value => 'success',
                        PropertyStatusEnum::DRAFT->value => 'warning',
                        PropertyStatusEnum::ARCHIVED->value => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_featured')
                    ->label($isAr ? 'مميز' : 'Featured')
                    ->toggleable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label($isAr ? 'متاح' : 'Active')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label($isAr ? 'تاريخ الإنشاء' : 'Created At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('publisher_type')
                    ->label($isAr ? 'نوع المعلن' : 'Publisher Type')
                    ->options([
                        'Company' => $isAr ? 'شركة' : 'Company',
                        'Broker' => $isAr ? 'وسيط عقاري' : 'Broker',
                        'Owner' => $isAr ? 'مالك' : 'Owner',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;
                        if (blank($val)) {
                            return $query;
                        }

                        return match ($val) {
                            'Company' => $query->whereIn('publisher_type', ['Company', Company::class]),
                            'Broker' => $query->whereIn('publisher_type', ['Broker', Broker::class]),
                            'Owner' => $query->whereIn('publisher_type', ['Owner', Owner::class]),
                            default => $query,
                        };
                    }),
                Tables\Filters\SelectFilter::make('company')
                    ->label($isAr ? 'الشركة' : 'Company')
                    ->options(fn (): array => Company::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload()
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query
                            ->whereIn('publisher_type', [Company::class, 'Company'])
                            ->where('publisher_id', $data['value']);
                    }),
                Tables\Filters\SelectFilter::make('city_id')
                    ->label($isAr ? 'المدينة' : 'City')
                    ->options(fn (): array => City::query()->get()->mapWithKeys(fn ($city) => [$city->id => (string) ($city->name ?? $city->id)])->all())
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('property_type')
                    ->label($isAr ? 'نوع العقار' : 'Property Type')
                    ->options(self::propertyTypeOptions()),
                Tables\Filters\SelectFilter::make('availability_type')
                    ->label($isAr ? 'نوع الإتاحة' : 'Availability')
                    ->options(self::availabilityTypeOptions()),
                Tables\Filters\SelectFilter::make('status')
                    ->label($isAr ? 'الحالة' : 'Status')
                    ->options(self::statusOptions()),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label($isAr ? 'متاح' : 'Active'),
                Tables\Filters\TernaryFilter::make('is_featured')
                    ->label($isAr ? 'مميز' : 'Featured'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label($isAr ? 'عرض' : 'View'),
                Tables\Actions\ActionGroup::make([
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

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['publisher', 'city', 'location', 'media'])
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProperties::route('/'),
            'create' => Pages\CreateProperty::route('/create'),
            'view' => Pages\ViewProperty::route('/{record}'),
            'edit' => Pages\EditProperty::route('/{record}/edit'),
        ];
    }

    private static function formatPublisher(Property $record): string
    {
        $isAr = app()->getLocale() === 'ar';
        $base = class_basename((string) $record->publisher_type);

        $typeLabel = match ($base) {
            'Company' => $isAr ? 'شركة' : 'Company',
            'Broker' => $isAr ? 'وسيط' : 'Broker',
            'Owner' => $isAr ? 'مالك' : 'Owner',
            default => $base ?: '—',
        };

        $name = $record->publisher?->name;

        return $name ? "{$typeLabel}: {$name}" : $typeLabel;
    }

    /**
     * @return array<string, string>
     */
    private static function propertyTypeOptions(): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            PropertyTypeEnum::APARTMENT->value => $isAr ? 'شقة' : 'Apartment',
            PropertyTypeEnum::HOTEL_APARTMENT->value => $isAr ? 'شقة فندقية' : 'Hotel Apartment',
            PropertyTypeEnum::VILLA->value => $isAr ? 'فيلا' : 'Villa',
            PropertyTypeEnum::DUPLEX->value => $isAr ? 'دوبلكس' : 'Duplex',
            PropertyTypeEnum::PENTHOUSE->value => $isAr ? 'بنتهاوس' : 'Penthouse',
            PropertyTypeEnum::STUDIO->value => $isAr ? 'ستوديو' : 'Studio',
            PropertyTypeEnum::COMMERCIAL->value => $isAr ? 'تجاري' : 'Commercial',
            PropertyTypeEnum::OFFICE->value => $isAr ? 'مكتب' : 'Office',
            PropertyTypeEnum::CLINIC->value => $isAr ? 'عيادة' : 'Clinic',
            PropertyTypeEnum::CHALET->value => $isAr ? 'شاليه' : 'Chalet',
            PropertyTypeEnum::OTHER->value => $isAr ? 'أخرى' : 'Other',
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function finishingTypeOptions(): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            FinishingTypeEnum::UNFINISHED->value => $isAr ? 'بدون تشطيب' : 'Unfinished',
            FinishingTypeEnum::SEMI_FINISHED->value => $isAr ? 'نصف تشطيب' : 'Semi Finished',
            FinishingTypeEnum::FULLY_FINISHED->value => $isAr ? 'تشطيب كامل' : 'Fully Finished',
            FinishingTypeEnum::SUPER_LUX->value => $isAr ? 'سوبر لوكس' : 'Super Lux',
            FinishingTypeEnum::ULTRA_SUPER_LUX->value => $isAr ? 'ألترا سوبر لوكس' : 'Ultra Super Lux',
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function availabilityTypeOptions(): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            AvailabilityTypeEnum::AVAILABLE_NOW->value => $isAr ? 'متاح الآن' : 'Available Now',
            AvailabilityTypeEnum::AVAILABLE_LATER->value => $isAr ? 'متاح لاحقاً' : 'Available Later',
            AvailabilityTypeEnum::UNAVAILABLE->value => $isAr ? 'غير متاح حالياً' : 'Unavailable',
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function statusOptions(): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            PropertyStatusEnum::DRAFT->value => $isAr ? 'مسودة' : 'Draft',
            PropertyStatusEnum::PUBLISHED->value => $isAr ? 'منشور' : 'Published',
            PropertyStatusEnum::ARCHIVED->value => $isAr ? 'مؤرشف' : 'Archived',
        ];
    }
}
