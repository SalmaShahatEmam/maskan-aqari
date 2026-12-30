<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CompoundResource\Pages;
use App\Models\Compound;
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
                        Forms\Components\Select::make('city_id')
                            ->label($isAr ? 'المدينة' : 'City')
                            ->relationship('city', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record): string => (string) ($record->name ?? $record->id))
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\Select::make('location_id')
                            ->label($isAr ? 'المنطقة / الحي' : 'Location / District')
                            ->relationship('location', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record): string => (string) ($record->name ?? $record->id))
                            ->searchable()
                            ->preload()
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
                Tables\Columns\TextColumn::make('city.name')
                    ->label($isAr ? 'المدينة' : 'City')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('location.name')
                    ->label($isAr ? 'المنطقة' : 'Location')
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
        return parent::getEloquentQuery()->with(['city', 'location']);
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
