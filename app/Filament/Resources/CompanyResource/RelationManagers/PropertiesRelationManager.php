<?php

namespace App\Filament\Resources\CompanyResource\RelationManagers;

use App\Enum\AvailabilityTypeEnum;
use App\Enum\PropertyStatusEnum;
use App\Enum\PropertyTypeEnum;
use App\Filament\Resources\PropertyResource;
use App\Filament\Support\MaskanAvatarProvider;
use App\Models\Property;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PropertiesRelationManager extends RelationManager
{
    protected static string $relationship = 'publishedProperties';

    protected static ?string $icon = 'heroicon-o-building-office';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return app()->getLocale() === 'ar' ? 'عقارات الشركة' : 'Company Properties';
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = $ownerRecord->publishedProperties()->count();

        return (string) $count;
    }

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        return 'primary';
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        $isAr = app()->getLocale() === 'ar';

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['city', 'location', 'employee', 'media'])
                ->withoutGlobalScopes([SoftDeletingScope::class]))
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\ImageColumn::make('cover_url')
                    ->label($isAr ? 'الصورة' : 'Cover')
                    ->state(fn (Property $record): string => $record->cover_url ?: MaskanAvatarProvider::propertyPlaceholderDataUri())
                    ->height(48)
                    ->width(64)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover']),
                Tables\Columns\TextColumn::make('title')
                    ->label($isAr ? 'العنوان' : 'Title')
                    ->searchable()
                    ->sortable()
                    ->limit(32)
                    ->tooltip(fn (Property $record): string => (string) $record->title)
                    ->description(fn (Property $record): string => collect([
                        $record->district,
                        $record->city?->name,
                    ])->filter()->implode(' • ')),
                Tables\Columns\TextColumn::make('property_type')
                    ->label($isAr ? 'النوع' : 'Type')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn ($state): string => self::propertyTypeLabel($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('monthly_price')
                    ->label($isAr ? 'السعر الشهري' : 'Monthly Price')
                    ->formatStateUsing(fn ($state, Property $record): string => filled($state)
                        ? number_format((float) $state, 0) . ' ' . ($record->currency ?: 'EGP')
                        : '—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('area_size')
                    ->label($isAr ? 'المساحة / الغرف' : 'Specs')
                    ->formatStateUsing(fn ($state, Property $record): string => sprintf(
                        '%s %s • %d %s • %d %s',
                        rtrim(rtrim((string) $record->area_size, '0'), '.'),
                        $isAr ? 'م²' : 'm²',
                        (int) $record->bedrooms,
                        $isAr ? 'غرف' : 'BD',
                        (int) $record->bathrooms,
                        $isAr ? 'حمام' : 'BA',
                    ))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('employee.name')
                    ->label($isAr ? 'الموظف المسؤول' : 'Employee')
                    ->placeholder($isAr ? 'مالك الشركة' : 'Company Owner')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('availability_type')
                    ->label($isAr ? 'الإتاحة' : 'Availability')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => self::availabilityLabel($state))
                    ->color(fn ($state): string => match ($state instanceof AvailabilityTypeEnum ? $state->value : $state) {
                        AvailabilityTypeEnum::AVAILABLE_NOW->value => 'success',
                        AvailabilityTypeEnum::AVAILABLE_LATER->value => 'warning',
                        default => 'gray',
                    })
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label($isAr ? 'الحالة' : 'Status')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => self::statusLabel($state))
                    ->color(fn ($state): string => match ($state instanceof PropertyStatusEnum ? $state->value : $state) {
                        PropertyStatusEnum::PUBLISHED->value => 'success',
                        PropertyStatusEnum::DRAFT->value => 'warning',
                        PropertyStatusEnum::ARCHIVED->value => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label($isAr ? 'متاح' : 'Active')
                    ->sortable(),
            ])
            ->filters([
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
            ->headerActions([
                Tables\Actions\Action::make('openAllProperties')
                    ->label($isAr ? 'فتح في صفحة العقارات' : 'Open in Properties Page')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (): string => PropertyResource::getUrl('index', [
                        'tableFilters' => [
                            'company' => ['value' => $this->getOwnerRecord()->getKey()],
                        ],
                    ])),
                Tables\Actions\Action::make('addProperty')
                    ->label($isAr ? 'إضافة عقار جديد' : 'Add Property')
                    ->icon('heroicon-o-plus')
                    ->color('primary')
                    ->url(fn (): string => PropertyResource::getUrl('create', [
                        'publisher_type' => 'Company',
                        'publisher_id' => $this->getOwnerRecord()->getKey(),
                    ])),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('editProperty')
                        ->label($isAr ? 'تعديل العقار' : 'Edit Property')
                        ->icon('heroicon-o-pencil-square')
                        ->url(fn (Property $record): string => PropertyResource::getUrl('edit', ['record' => $record])),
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
            ->emptyStateHeading($isAr ? 'لا توجد عقارات لهذه الشركة بعد' : 'No properties for this company yet')
            ->emptyStateDescription($isAr ? 'ستظهر هنا جميع العقارات التابعة لهذه الشركة فور إضافتها.' : 'All properties published by this company will appear here.')
            ->emptyStateIcon('heroicon-o-building-office')
            ->defaultSort('id', 'desc');
    }

    private static function propertyTypeLabel(mixed $state): string
    {
        $value = $state instanceof PropertyTypeEnum ? $state->value : (string) $state;

        return self::propertyTypeOptions()[$value] ?? $value;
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

    private static function availabilityLabel(mixed $state): string
    {
        $isAr = app()->getLocale() === 'ar';
        $value = $state instanceof AvailabilityTypeEnum ? $state->value : (string) $state;

        return match ($value) {
            AvailabilityTypeEnum::AVAILABLE_NOW->value => $isAr ? 'متاح الآن' : 'Available Now',
            AvailabilityTypeEnum::AVAILABLE_LATER->value => $isAr ? 'متاح لاحقاً' : 'Scheduled',
            default => $value ?: '—',
        };
    }

    private static function statusLabel(mixed $state): string
    {
        $value = $state instanceof PropertyStatusEnum ? $state->value : (string) $state;

        return self::statusOptions()[$value] ?? $value;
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
