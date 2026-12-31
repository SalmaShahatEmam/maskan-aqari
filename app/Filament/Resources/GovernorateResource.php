<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GovernorateResource\Pages;
use App\Models\Governorate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GovernorateResource extends Resource
{
    protected static ?string $model = Governorate::class;

    protected static ?string $navigationIcon = 'heroicon-o-map';

    protected static ?string $navigationGroup = 'properties';

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'المحافظات' : 'Governorates';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'محافظة' : 'Governorate';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'المحافظات' : 'Governorates';
    }

    public static function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Section::make($isAr ? 'بيانات المحافظة' : 'Governorate Details')
                    ->columns(2)
                    ->schema([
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
                Tables\Columns\TextColumn::make('name_ar')
                    ->label($isAr ? 'الاسم (عربي)' : 'Name (AR)')
                    ->state(fn (Governorate $record): ?string => $record->getTranslation('name', 'ar', false))
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('name->ar', 'LIKE', "%{$search}%")),
                Tables\Columns\TextColumn::make('name_en')
                    ->label($isAr ? 'الاسم (إنجليزي)' : 'Name (EN)')
                    ->state(fn (Governorate $record): ?string => $record->getTranslation('name', 'en', false))
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('name->en', 'LIKE', "%{$search}%")),
                Tables\Columns\TextColumn::make('code')
                    ->label($isAr ? 'الكود' : 'Code')
                    ->placeholder('—')
                    ->badge(),
                Tables\Columns\TextColumn::make('cities_count')
                    ->label($isAr ? 'عدد المدن' : 'Cities')
                    ->counts('cities')
                    ->badge()
                    ->color('info'),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label($isAr ? 'مفعلة' : 'Active')
                    ->sortable(),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGovernorates::route('/'),
            'create' => Pages\CreateGovernorate::route('/create'),
            'edit' => Pages\EditGovernorate::route('/{record}/edit'),
        ];
    }
}
