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
                Forms\Components\Grid::make(['default' => 1, 'lg' => 3])
                    ->schema([
                        Forms\Components\Group::make()
                            ->columnSpan(['default' => 1, 'lg' => 2])
                            ->schema([
                                Forms\Components\Tabs::make('locale_tabs')
                                    ->tabs([
                                        Forms\Components\Tabs\Tab::make($isAr ? 'العربية' : 'Arabic')
                                            ->icon('heroicon-o-language')
                                            ->schema([
                                                Forms\Components\TextInput::make('title.ar')
                                                    ->label($isAr ? 'العنوان (عربي)' : 'Title (Arabic)')
                                                    ->live(onBlur: true)
                                                    ->required()
                                                    ->maxLength(255),
                                                Forms\Components\Textarea::make('description.ar')
                                                    ->label($isAr ? 'الوصف (عربي)' : 'Description (Arabic)')
                                                    ->live(onBlur: true)
                                                    ->required()
                                                    ->rows(4)
                                                    ->maxLength(2000),
                                            ]),
                                        Forms\Components\Tabs\Tab::make('English')
                                            ->icon('heroicon-o-globe-alt')
                                            ->schema([
                                                Forms\Components\TextInput::make('title.en')
                                                    ->label($isAr ? 'العنوان (إنجليزي)' : 'Title (English)')
                                                    ->live(onBlur: true)
                                                    ->required()
                                                    ->maxLength(255),
                                                Forms\Components\Textarea::make('description.en')
                                                    ->label($isAr ? 'الوصف (إنجليزي)' : 'Description (English)')
                                                    ->live(onBlur: true)
                                                    ->required()
                                                    ->rows(4)
                                                    ->maxLength(2000),
                                            ]),
                                    ]),

                                Forms\Components\Section::make($isAr ? 'الصورة والإعدادات' : 'Image & Settings')
                                    ->columns(['default' => 1, 'sm' => 2])
                                    ->schema([
                                        Forms\Components\FileUpload::make('image')
                                            ->label($isAr ? 'الصورة' : 'Image')
                                            ->image()
                                            ->maxSize(4096)
                                            ->storeFiles(false)
                                            ->required(fn (string $operation): bool => $operation === 'create')
                                            ->helperText($isAr
                                                ? 'يُفضّل نسبة عرض إلى ارتفاع 4:3 بدقة واضحة.'
                                                : 'Recommended 4:3 aspect ratio with crisp resolution.')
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
                            ]),

                        Forms\Components\Section::make($isAr ? 'معاينة الجوال' : 'Mobile Preview')
                            ->columnSpan(1)
                            ->schema([
                                Forms\Components\Placeholder::make('mobile_preview')
                                    ->hiddenLabel()
                                    ->content(fn (Forms\Get $get, ?Onboarding $record) => view('filament.onboarding.preview', [
                                        'title' => $isAr ? ($get('title.ar') ?: $record?->getTranslation('title', 'ar', false)) : ($get('title.en') ?: $record?->getTranslation('title', 'en', false)),
                                        'description' => $isAr ? ($get('description.ar') ?: $record?->getTranslation('description', 'ar', false)) : ($get('description.en') ?: $record?->getTranslation('description', 'en', false)),
                                        'imageUrl' => $record?->image_url,
                                    ])),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        $isAr = app()->getLocale() === 'ar';

        return $table
            ->description($isAr ? 'يمكنك سحب الصفوف لإعادة ترتيب ظهور الشاشات في التطبيق.' : 'Drag and drop rows to reorder onboarding screens in the app.')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\ImageColumn::make('image_url')
                    ->label($isAr ? 'الصورة' : 'Image')
                    ->state(fn (Onboarding $record): ?string => $record->image_url)
                    ->height(54)
                    ->width(82)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover']),
                Tables\Columns\TextColumn::make('title_display')
                    ->label($isAr ? 'العنوان والوصف' : 'Title & Description')
                    ->state(fn (Onboarding $record): ?string => $record->getTranslation('title', $isAr ? 'ar' : 'en', false))
                    ->description(fn (Onboarding $record): ?string => str((string) $record->getTranslation('description', $isAr ? 'ar' : 'en', false))->limit(68)->toString())
                    ->searchable(query: fn (Builder $query, string $search) => $query
                        ->where('title->ar', 'LIKE', "%{$search}%")
                        ->orWhere('title->en', 'LIKE', "%{$search}%"))
                    ->weight('semibold')
                    ->wrap(),
                Tables\Columns\TextColumn::make('title_secondary')
                    ->label($isAr ? 'العنوان (EN)' : 'Title (AR)')
                    ->state(fn (Onboarding $record): ?string => $record->getTranslation('title', $isAr ? 'en' : 'ar', false))
                    ->limit(36)
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label($isAr ? 'الترتيب' : 'Order')
                    ->badge()
                    ->color('gray')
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
