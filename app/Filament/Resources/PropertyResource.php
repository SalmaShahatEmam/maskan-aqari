<?php

namespace App\Filament\Resources;

use App\Enum\AvailabilityTypeEnum;
use App\Enum\FinishingTypeEnum;
use App\Enum\PropertyStatusEnum;
use App\Enum\PropertyTypeEnum;
use App\Filament\Resources\PropertyResource\Pages;
use App\Models\Amenity;
use App\Models\Broker;
use App\Models\Company;
use App\Models\Owner;
use App\Models\Property;
use Filament\Forms;
use Filament\Forms\Form;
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

    public static function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Section::make($isAr ? 'البيانات الأساسية' : 'Basic Information')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label($isAr ? 'عنوان العقار' : 'Title')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('property_type')
                            ->label($isAr ? 'نوع العقار' : 'Property Type')
                            ->options(self::propertyTypeOptions())
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('publisher_type')
                            ->label($isAr ? 'نوع المعلن' : 'Publisher Type')
                            ->options([
                                Company::class => $isAr ? 'شركة' : 'Company',
                                Broker::class => $isAr ? 'وسيط عقاري' : 'Broker',
                                Owner::class => $isAr ? 'مالك' : 'Owner',
                            ])
                            ->required()
                            ->live()
                            ->native(false),
                        Forms\Components\Select::make('publisher_id')
                            ->label($isAr ? 'المعلن' : 'Publisher')
                            ->options(function (Forms\Get $get): array {
                                return match ($get('publisher_type')) {
                                    Company::class => Company::query()->pluck('name', 'id')->all(),
                                    Broker::class => Broker::query()->pluck('name', 'id')->all(),
                                    Owner::class => Owner::query()->pluck('name', 'id')->all(),
                                    default => [],
                                };
                            })
                            ->searchable()
                            ->required()
                            ->native(false),
                        Forms\Components\Textarea::make('description')
                            ->label($isAr ? 'الوصف' : 'Description')
                            ->rows(3)
                            ->columnSpanFull()
                            ->nullable(),
                    ]),

                Forms\Components\Section::make($isAr ? 'الموقع' : 'Location')
                    ->columns(3)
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
                        Forms\Components\TextInput::make('compound_name')
                            ->label($isAr ? 'اسم الكمبوند' : 'Compound Name')
                            ->nullable()
                            ->maxLength(190),
                        Forms\Components\TextInput::make('building_number')
                            ->label($isAr ? 'رقم المبنى' : 'Building Number')
                            ->nullable()
                            ->maxLength(100),
                        Forms\Components\TextInput::make('address')
                            ->label($isAr ? 'العنوان' : 'Address')
                            ->nullable()
                            ->maxLength(255),
                    ]),

                Forms\Components\Section::make($isAr ? 'المواصفات والمميزات' : 'Specifications & Amenities')
                    ->columns(3)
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

                Forms\Components\Section::make($isAr ? 'الأسعار والإتاحة والحالة' : 'Pricing, Availability & Status')
                    ->columns(3)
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
            ]);
    }

    public static function table(Table $table): Table
    {
        $isAr = app()->getLocale() === 'ar';

        return $table
            ->searchPlaceholder($isAr ? 'ابحث بعنوان العقار أو الحي...' : 'Search by property title or district...')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->label($isAr ? 'العنوان' : 'Title')
                    ->searchable()
                    ->sortable()
                    ->limit(35),
                Tables\Columns\TextColumn::make('property_type')
                    ->label($isAr ? 'النوع' : 'Type')
                    ->badge()
                    ->formatStateUsing(fn ($state) => self::propertyTypeOptions()[$state instanceof PropertyTypeEnum ? $state->value : $state] ?? (string) ($state instanceof PropertyTypeEnum ? $state->value : $state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('publisher_type')
                    ->label($isAr ? 'المعلن' : 'Publisher')
                    ->formatStateUsing(fn (?string $state, Property $record): string => class_basename((string) $state) . ($record->publisher?->name ? ': ' . $record->publisher->name : ''))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('district')
                    ->label($isAr ? 'الحي' : 'District')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('monthly_price')
                    ->label($isAr ? 'شهري' : 'Monthly')
                    ->numeric(decimalPlaces: 2)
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
                Tables\Filters\SelectFilter::make('property_type')
                    ->label($isAr ? 'نوع العقار' : 'Property Type')
                    ->options(self::propertyTypeOptions()),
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
            ->with(['publisher', 'city', 'location'])
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProperties::route('/'),
            'create' => Pages\CreateProperty::route('/create'),
            'edit' => Pages\EditProperty::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function propertyTypeOptions(): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            PropertyTypeEnum::APARTMENT->value => $isAr ? 'شقة' : 'Apartment',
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
