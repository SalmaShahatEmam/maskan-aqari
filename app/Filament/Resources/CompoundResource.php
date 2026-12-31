<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CompoundResource\Pages;
use App\Models\City;
use App\Models\Compound;
use App\Models\Governorate;
use App\Models\Location;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CompoundResource extends Resource
{
    protected static ?string $model = Compound::class;

    protected static ?string $navigationIcon = 'heroicon-o-home-modern';

    protected static ?string $navigationGroup = 'properties';

    protected static ?int $navigationSort = 7;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'الكمبوندات' : 'Compounds';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'كمبوند' : 'Compound';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'الكمبوندات' : 'Compounds';
    }

    public static function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Section::make($isAr ? 'بيانات الكمبوند' : 'Compound Details')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name.ar')
                            ->label($isAr ? 'اسم الكمبوند (عربي)' : 'Name (Arabic)')
                            ->required()
                            ->maxLength(190),
                        Forms\Components\TextInput::make('name.en')
                            ->label($isAr ? 'اسم الكمبوند (إنجليزي)' : 'Name (English)')
                            ->required()
                            ->maxLength(190),
                        Forms\Components\Select::make('governorate_id')
                            ->label($isAr ? 'المحافظة' : 'Governorate')
                            ->options(fn (): array => Governorate::query()
                                ->orderBy('id')
                                ->get()
                                ->mapWithKeys(fn (Governorate $gov): array => [
                                    $gov->id => (string) ($gov->getTranslation('name', app()->getLocale(), false)
                                        ?: $gov->getTranslation('name', 'en', false)
                                        ?: $gov->id),
                                ])
                                ->all())
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set): void {
                                $set('city_id', null);
                                $set('location_id', null);
                            })
                            ->nullable(),
                        Forms\Components\Select::make('city_id')
                            ->label($isAr ? 'المدينة' : 'City')
                            ->options(fn (Forms\Get $get): array => City::query()
                                ->when($get('governorate_id'), fn (Builder $query, $govId) => $query->where('governorate_id', $govId))
                                ->orderBy('id')
                                ->get()
                                ->mapWithKeys(fn (City $city): array => [
                                    $city->id => (string) ($city->getTranslation('name', app()->getLocale(), false)
                                        ?: $city->getTranslation('name', 'en', false)
                                        ?: $city->id),
                                ])
                                ->all())
                            ->live()
                            ->afterStateUpdated(fn (Forms\Set $set) => $set('location_id', null))
                            ->nullable(),
                        Forms\Components\Select::make('location_id')
                            ->label($isAr ? 'المنطقة / الحي' : 'Location / District')
                            ->options(function (Forms\Get $get): array {
                                $locale = app()->getLocale();
                                $cityId = $get('city_id');

                                return Location::query()
                                    ->when($cityId, fn (Builder $query) => $query->where('city_id', $cityId))
                                    ->orderBy('id')
                                    ->get()
                                    ->mapWithKeys(fn (Location $location): array => [
                                        $location->id => (string) ($location->getTranslation('name', $locale, false)
                                            ?: $location->getTranslation('name', 'en', false)
                                            ?: $location->id),
                                    ])
                                    ->all();
                            })
                            ->nullable(),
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
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name_ar')
                    ->label($isAr ? 'الاسم (عربي)' : 'Name (AR)')
                    ->state(fn (Compound $record): ?string => $record->getTranslation('name', 'ar', false))
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('name->ar', 'LIKE', "%{$search}%")),
                Tables\Columns\TextColumn::make('name_en')
                    ->label($isAr ? 'الاسم (إنجليزي)' : 'Name (EN)')
                    ->state(fn (Compound $record): ?string => $record->getTranslation('name', 'en', false))
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('name->en', 'LIKE', "%{$search}%")),
                Tables\Columns\TextColumn::make('governorate.name')
                    ->label($isAr ? 'المحافظة' : 'Governorate')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('city.name')
                    ->label($isAr ? 'المدينة' : 'City')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('location.name')
                    ->label($isAr ? 'المنطقة / الحي' : 'District')
                    ->placeholder('—'),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label($isAr ? 'مفعل' : 'Active')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label($isAr ? 'الحالة' : 'Status'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['governorate', 'city', 'location']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompounds::route('/'),
            'create' => Pages\CreateCompound::route('/create'),
            'edit' => Pages\EditCompound::route('/{record}/edit'),
        ];
    }
}
