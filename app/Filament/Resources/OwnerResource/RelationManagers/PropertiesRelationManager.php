<?php

namespace App\Filament\Resources\OwnerResource\RelationManagers;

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
    protected static string $relationship = 'properties';

    protected static ?string $icon = 'heroicon-o-building-office';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return app()->getLocale() === 'ar' ? 'عقارات المالك' : 'Owner Properties';
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->properties()->count();
    }

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        return $ownerRecord->properties()->count() > 0 ? 'primary' : 'gray';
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
                ->with(['city', 'location', 'media'])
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
                    ])->filter()->implode(' · ')),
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
                Tables\Columns\TextColumn::make('status')
                    ->label($isAr ? 'الحالة' : 'Status')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => self::statusLabel($state))
                    ->color(fn ($state): string => match ($state instanceof PropertyStatusEnum ? $state->value : $state) {
                        PropertyStatusEnum::PUBLISHED->value => 'success',
                        PropertyStatusEnum::DRAFT->value => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label($isAr ? 'متاح' : 'Active')
                    ->sortable(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('addProperty')
                    ->label($isAr ? 'إضافة عقار جديد' : 'Add Property')
                    ->icon('heroicon-o-plus')
                    ->color('primary')
                    ->url(fn (): string => PropertyResource::getUrl('create', [
                        'publisher_type' => 'Owner',
                        'publisher_id' => $this->getOwnerRecord()->getKey(),
                    ])),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('viewProperty')
                        ->label($isAr ? 'عرض العقار' : 'View Property')
                        ->icon('heroicon-o-eye')
                        ->url(fn (Property $record): string => PropertyResource::getUrl('view', ['record' => $record])),
                    Tables\Actions\Action::make('editProperty')
                        ->label($isAr ? 'تعديل العقار' : 'Edit Property')
                        ->icon('heroicon-o-pencil-square')
                        ->url(fn (Property $record): string => PropertyResource::getUrl('edit', ['record' => $record])),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                ]),
            ])
            ->emptyStateHeading($isAr ? 'لا توجد عقارات لهذا المالك بعد' : 'No properties for this owner yet')
            ->emptyStateDescription($isAr ? 'ستظهر هنا جميع العقارات التابعة لهذا المالك فور إضافتها.' : 'All properties listed by this owner will appear here.')
            ->emptyStateIcon('heroicon-o-building-office')
            ->defaultSort('id', 'desc');
    }

    private static function propertyTypeLabel(mixed $state): string
    {
        $isAr = app()->getLocale() === 'ar';
        $value = $state instanceof PropertyTypeEnum ? $state->value : (string) $state;

        return match ($value) {
            PropertyTypeEnum::APARTMENT->value => $isAr ? 'شقة' : 'Apartment',
            PropertyTypeEnum::VILLA->value => $isAr ? 'فيلا' : 'Villa',
            PropertyTypeEnum::DUPLEX->value => $isAr ? 'دوبلكس' : 'Duplex',
            PropertyTypeEnum::PENTHOUSE->value => $isAr ? 'بنتهاوس' : 'Penthouse',
            PropertyTypeEnum::STUDIO->value => $isAr ? 'ستوديو' : 'Studio',
            PropertyTypeEnum::COMMERCIAL->value => $isAr ? 'تجاري' : 'Commercial',
            PropertyTypeEnum::OFFICE->value => $isAr ? 'مكتب' : 'Office',
            PropertyTypeEnum::CLINIC->value => $isAr ? 'عيادة' : 'Clinic',
            PropertyTypeEnum::CHALET->value => $isAr ? 'شاليه' : 'Chalet',
            default => $isAr ? 'أخرى' : 'Other',
        };
    }

    private static function statusLabel(mixed $state): string
    {
        $isAr = app()->getLocale() === 'ar';
        $value = $state instanceof PropertyStatusEnum ? $state->value : (string) $state;

        return match ($value) {
            PropertyStatusEnum::PUBLISHED->value => $isAr ? 'منشور' : 'Published',
            PropertyStatusEnum::DRAFT->value => $isAr ? 'مسودة' : 'Draft',
            PropertyStatusEnum::ARCHIVED->value => $isAr ? 'مؤرشف' : 'Archived',
            default => $value,
        };
    }
}
