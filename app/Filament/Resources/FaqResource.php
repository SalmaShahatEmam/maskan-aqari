<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FaqResource\Pages;
use App\Models\Faq;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';

    protected static ?string $navigationGroup = 'content';

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'الأسئلة الشائعة' : 'FAQs';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'سؤال شائع' : 'FAQ';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'الأسئلة الشائعة' : 'FAQs';
    }

    public static function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Section::make($isAr ? 'بيانات السؤال' : 'FAQ Details')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('question.ar')
                            ->label($isAr ? 'السؤال (عربي)' : 'Question (Arabic)')
                            ->required()
                            ->maxLength(500),
                        Forms\Components\TextInput::make('question.en')
                            ->label($isAr ? 'السؤال (إنجليزي)' : 'Question (English)')
                            ->required()
                            ->maxLength(500),
                        Forms\Components\Textarea::make('answer.ar')
                            ->label($isAr ? 'الإجابة (عربي)' : 'Answer (Arabic)')
                            ->required()
                            ->rows(4)
                            ->maxLength(5000),
                        Forms\Components\Textarea::make('answer.en')
                            ->label($isAr ? 'الإجابة (إنجليزي)' : 'Answer (English)')
                            ->required()
                            ->rows(4)
                            ->maxLength(5000),
                        Forms\Components\TextInput::make('icon')
                            ->label($isAr ? 'الأيقونة (اختياري)' : 'Icon (optional)')
                            ->placeholder('home_plus, edit, refresh, shield, building')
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
                Tables\Columns\TextColumn::make('question_ar')
                    ->label($isAr ? 'السؤال (عربي)' : 'Question (AR)')
                    ->state(fn (Faq $record): ?string => $record->getTranslation('question', 'ar', false))
                    ->searchable(query: fn ($query, string $search) => $query->where('question->ar', 'LIKE', "%{$search}%"))
                    ->limit(50)
                    ->wrap(),
                Tables\Columns\TextColumn::make('question_en')
                    ->label($isAr ? 'السؤال (إنجليزي)' : 'Question (EN)')
                    ->state(fn (Faq $record): ?string => $record->getTranslation('question', 'en', false))
                    ->searchable(query: fn ($query, string $search) => $query->where('question->en', 'LIKE', "%{$search}%"))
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFaqs::route('/'),
            'create' => Pages\CreateFaq::route('/create'),
            'edit' => Pages\EditFaq::route('/{record}/edit'),
        ];
    }
}
