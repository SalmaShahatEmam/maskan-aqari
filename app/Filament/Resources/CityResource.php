<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CityResource\Pages;
use App\Models\City;
use App\Models\Governorate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CityResource extends Resource
{
    protected static ?string $model = City::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $navigationGroup = 'properties';

    protected static ?int $navigationSort = 5;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'المدن' : 'Cities';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'مدينة' : 'City';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'المدن' : 'Cities';
    }

    public static function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Section::make($isAr ? 'بيانات المدينة' : 'City Details')
                    ->columns(2)
                    ->schema([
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
                            ->required()
                            ->native(false),
                        Forms\Components\Toggle::make('is_active')
                            ->label($isAr ? 'مفعلة' : 'Active')
                            ->default(true)
                            ->inline(false),
                        Forms\Components\TextInput::make('name.ar')
                            ->label($isAr ? 'الاسم (عربي)' : 'Name (Arabic)')
                            ->required()
                            ->maxLength(190),
                        Forms\Components\TextInput::make('name.en')
                            ->label($isAr ? 'الاسم (إنجليزي)' : 'Name (English)')
                            ->required()
                            ->maxLength(190),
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
                    ->state(fn (City $record): string => (string) ($record->governorate?->getTranslation('name', app()->getLocale(), false) ?? '—'))
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('name_ar')
                    ->label($isAr ? 'الاسم (عربي)' : 'Name (AR)')
                    ->state(fn (City $record): ?string => $record->getTranslation('name', 'ar', false))
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('name->ar', 'LIKE', "%{$search}%")),
                Tables\Columns\TextColumn::make('name_en')
                    ->label($isAr ? 'الاسم (إنجليزي)' : 'Name (EN)')
                    ->state(fn (City $record): ?string => $record->getTranslation('name', 'en', false))
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('name->en', 'LIKE', "%{$search}%")),
                Tables\Columns\TextColumn::make('locations_count')
                    ->label($isAr ? 'المناطق / الأحياء' : 'Districts')
                    ->counts('locations')
                    ->badge()
                    ->color('info'),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label($isAr ? 'مفعلة' : 'Active')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('governorate_id')
                    ->label($isAr ? 'المحافظة' : 'Governorate')
                    ->options(fn (): array => Governorate::query()
                        ->orderBy('id')
                        ->get()
                        ->mapWithKeys(fn (Governorate $gov): array => [
                            $gov->id => (string) ($gov->getTranslation('name', app()->getLocale(), false)
                                ?: $gov->id),
                        ])
                        ->all()),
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
        return parent::getEloquentQuery()->with(['governorate']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCities::route('/'),
            'create' => Pages\CreateCity::route('/create'),
            'edit' => Pages\EditCity::route('/{record}/edit'),
        ];
    }
}
