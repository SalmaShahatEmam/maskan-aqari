<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PrivacyPolicySectionResource\Pages;
use App\Models\PrivacyPolicySection;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PrivacyPolicySectionResource extends Resource
{
    protected static ?string $model = PrivacyPolicySection::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'content';

    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'سياسة الخصوصية' : 'Privacy Policy';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'بند سياسة الخصوصية' : 'Privacy Policy Section';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'سياسة الخصوصية' : 'Privacy Policy';
    }

    public static function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Section::make($isAr ? 'بيانات البند' : 'Section Details')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('title.ar')
                            ->label($isAr ? 'العنوان (عربي)' : 'Title (Arabic)')
                            ->placeholder('1. مقدمة')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('title.en')
                            ->label($isAr ? 'العنوان (إنجليزي)' : 'Title (English)')
                            ->placeholder('1. Introduction')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('content.ar')
                            ->label($isAr ? 'المحتوى (عربي)' : 'Content (Arabic)')
                            ->required()
                            ->rows(6)
                            ->maxLength(10000),
                        Forms\Components\Textarea::make('content.en')
                            ->label($isAr ? 'المحتوى (إنجليزي)' : 'Content (English)')
                            ->required()
                            ->rows(6)
                            ->maxLength(10000),
                        Forms\Components\TextInput::make('icon')
                            ->label($isAr ? 'الأيقونة (اختياري)' : 'Icon (optional)')
                            ->placeholder('file_text, database, lock, share')
                            ->maxLength(100),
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
                Tables\Columns\TextColumn::make('title_ar')
                    ->label($isAr ? 'العنوان (عربي)' : 'Title (AR)')
                    ->state(fn (PrivacyPolicySection $record): ?string => $record->getTranslation('title', 'ar', false))
                    ->searchable(query: fn ($query, string $search) => $query->where('title->ar', 'LIKE', "%{$search}%"))
                    ->limit(50)
                    ->wrap(),
                Tables\Columns\TextColumn::make('title_en')
                    ->label($isAr ? 'العنوان (إنجليزي)' : 'Title (EN)')
                    ->state(fn (PrivacyPolicySection $record): ?string => $record->getTranslation('title', 'en', false))
                    ->searchable(query: fn ($query, string $search) => $query->where('title->en', 'LIKE', "%{$search}%"))
                    ->limit(50)
                    ->wrap()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('icon')
                    ->label($isAr ? 'الأيقونة' : 'Icon')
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
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPrivacyPolicySections::route('/'),
            'create' => Pages\CreatePrivacyPolicySection::route('/create'),
            'edit' => Pages\EditPrivacyPolicySection::route('/{record}/edit'),
        ];
    }
}
