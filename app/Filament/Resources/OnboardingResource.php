<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OnboardingResource\Pages;
use App\Models\Onboarding;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class OnboardingResource extends Resource
{
    protected static ?string $model = Onboarding::class;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationGroup = 'content';

    protected static ?string $slug = 'onboarding-screens';

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.onboarding');
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'شاشة ترحيب' : 'Onboarding Screen';
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.nav.onboarding');
    }

    public static function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Section::make($isAr ? 'بيانات شاشة الترحيب' : 'Onboarding Screen Details')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('title.ar')
                            ->label($isAr ? 'العنوان (عربي)' : 'Title (Arabic)')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('title.en')
                            ->label($isAr ? 'العنوان (إنجليزي)' : 'Title (English)')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description.ar')
                            ->label($isAr ? 'الوصف (عربي)' : 'Description (Arabic)')
                            ->required()
                            ->rows(4)
                            ->maxLength(2000),
                        Forms\Components\Textarea::make('description.en')
                            ->label($isAr ? 'الوصف (إنجليزي)' : 'Description (English)')
                            ->required()
                            ->rows(4)
                            ->maxLength(2000),
                        Forms\Components\Placeholder::make('current_image')
                            ->label($isAr ? 'الصورة الحالية' : 'Current Image')
                            ->visible(fn (?Onboarding $record): bool => filled($record?->image_url))
                            ->content(fn (?Onboarding $record): HtmlString => new HtmlString(
                                '<img src="' . e((string) $record?->image_url) . '" alt="Onboarding" class="h-32 rounded-lg border object-cover" />'
                            ))
                            ->columnSpanFull(),
                        Forms\Components\FileUpload::make('image')
                            ->label($isAr ? 'الصورة' : 'Image')
                            ->image()
                            ->maxSize(4096)
                            ->storeFiles(false)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->helperText($isAr
                                ? 'سيتم حفظ الصورة داخل مكتبة الوسائط (media).'
                                : 'The image will be saved in Spatie Media Library (media).')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('sort_order')
                            ->label($isAr ? 'الترتيب' : 'Sort Order')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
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
                Tables\Columns\ImageColumn::make('image_url')
                    ->label($isAr ? 'الصورة' : 'Image')
                    ->state(fn (Onboarding $record): ?string => $record->image_url)
                    ->height(56)
                    ->width(84),
                Tables\Columns\TextColumn::make('title_ar')
                    ->label($isAr ? 'العنوان (عربي)' : 'Title (AR)')
                    ->state(fn (Onboarding $record): ?string => $record->getTranslation('title', 'ar', false))
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('title->ar', 'LIKE', "%{$search}%"))
                    ->limit(40)
                    ->wrap(),
                Tables\Columns\TextColumn::make('title_en')
                    ->label($isAr ? 'العنوان (إنجليزي)' : 'Title (EN)')
                    ->state(fn (Onboarding $record): ?string => $record->getTranslation('title', 'en', false))
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('title->en', 'LIKE', "%{$search}%"))
                    ->limit(40)
                    ->wrap()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('description_preview')
                    ->label($isAr ? 'الوصف' : 'Description')
                    ->state(fn (Onboarding $record): ?string => $record->getTranslation('description', $isAr ? 'ar' : 'en', false))
                    ->limit(50)
                    ->wrap()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label($isAr ? 'الترتيب' : 'Order')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label($isAr ? 'مفعل' : 'Active')
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label($isAr ? 'آخر تعديل' : 'Updated At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('media');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOnboardings::route('/'),
            'create' => Pages\CreateOnboarding::route('/create'),
            'edit' => Pages\EditOnboarding::route('/{record}/edit'),
        ];
    }
}
