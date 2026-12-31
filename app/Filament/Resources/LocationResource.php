<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LocationResource\Pages;
use App\Models\City;
use App\Models\Governorate;
use App\Models\Location;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LocationResource extends Resource
{
    protected static ?string $model = Location::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationGroup = 'properties';

    protected static ?int $navigationSort = 6;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'المناطق والأحياء' : 'Districts / Areas';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'منطقة / حي' : 'District';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'المناطق والأحياء' : 'Districts / Areas';
    }

    public static function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Section::make($isAr ? 'بيانات المنطقة / الحي' : 'District Details')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('governorate_id')
                            ->label($isAr ? 'المحافظة' : 'Governorate')
                            ->options(fn (): array => Governorate::query()
                                ->orderBy('id')
                                ->get()
                                ->mapWithKeys(fn (Governorate $gov): array => [
                                    $gov->id => (string) ($gov->getTranslation('name', app()->getLocale(), false)
                                        ?: $gov->id),
                                ])
                                ->all())
                            ->dehydrated(false)
                            ->live()
                            ->afterStateUpdated(fn (Forms\Set $set) => $set('city_id', null))
                            ->afterStateHydrated(function (Forms\Set $set, ?Location $record): void {
                                if ($record?->city?->governorate_id) {
                                    $set('governorate_id', $record->city->governorate_id);
                                }
                            }),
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
                            ->required(),
                        Forms\Components\TextInput::make('name.ar')
                            ->label($isAr ? 'الاسم (عربي)' : 'Name (Arabic)')
                            ->required()
                            ->maxLength(190),
                        Forms\Components\TextInput::make('name.en')
                            ->label($isAr ? 'الاسم (إنجليزي)' : 'Name (English)')
                            ->required()
                            ->maxLength(190),
                        Forms\Components\TextInput::make('code')
                            ->label($isAr ? 'الكود' : 'Code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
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
                Tables\Columns\TextColumn::make('id')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('governorate_name')
                    ->label($isAr ? 'المحافظة' : 'Governorate')
                    ->state(fn (Location $record): string => (string) ($record->city?->governorate?->getTranslation('name', app()->getLocale(), false) ?? '—'))
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('city_name')
                    ->label($isAr ? 'المدينة' : 'City')
                    ->state(fn (Location $record): string => (string) ($record->city?->getTranslation('name', app()->getLocale(), false) ?? '—'))
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('name_ar')
                    ->label($isAr ? 'الاسم (عربي)' : 'Name (AR)')
                    ->state(fn (Location $record): ?string => $record->getTranslation('name', 'ar', false))
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('name->ar', 'LIKE', "%{$search}%")),
                Tables\Columns\TextColumn::make('name_en')
                    ->label($isAr ? 'الاسم (إنجليزي)' : 'Name (EN)')
                    ->state(fn (Location $record): ?string => $record->getTranslation('name', 'en', false))
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('name->en', 'LIKE', "%{$search}%")),
                Tables\Columns\TextColumn::make('code')->label($isAr ? 'الكود' : 'Code')->badge(),
                Tables\Columns\ToggleColumn::make('is_active')->label($isAr ? 'مفعلة' : 'Active')->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label($isAr ? 'الحالة' : 'Status'),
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
            ->defaultSort('id', 'asc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['city.governorate']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLocations::route('/'),
            'create' => Pages\CreateLocation::route('/create'),
            'edit' => Pages\EditLocation::route('/{record}/edit'),
        ];
    }
}
