<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FaqFeedbackResource\Pages;
use App\Models\Faq;
use App\Models\FaqFeedback;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FaqFeedbackResource extends Resource
{
    protected static ?string $model = FaqFeedback::class;

    protected static ?string $navigationIcon = 'heroicon-o-hand-thumb-up';

    protected static ?string $navigationGroup = 'content';

    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'تقييمات الأسئلة الشائعة' : 'FAQ Feedback';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'تقييم' : 'Feedback';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'تقييمات الأسئلة الشائعة' : 'FAQ Feedback';
    }

    public static function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Section::make($isAr ? 'بيانات التقييم' : 'Feedback Details')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('faq_id')
                            ->label($isAr ? 'السؤال' : 'FAQ')
                            ->options(fn (): array => Faq::query()
                                ->orderBy('sort_order')
                                ->get()
                                ->mapWithKeys(fn (Faq $faq): array => [
                                    $faq->id => (string) ($faq->getTranslation('question', $isAr ? 'ar' : 'en', false)
                                        ?: $faq->getTranslation('question', 'en', false)
                                        ?: "#{$faq->id}"),
                                ])
                                ->all())
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('user_id')
                            ->label($isAr ? 'المستخدم (اختياري)' : 'User (optional)')
                            ->relationship('user', 'email')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\Toggle::make('is_helpful')
                            ->label($isAr ? 'هل كانت الإجابة مفيدة؟' : 'Was the answer helpful?')
                            ->default(true)
                            ->inline(false),
                        Forms\Components\Textarea::make('comment')
                            ->label($isAr ? 'ملاحظة / تعليق' : 'Comment')
                            ->rows(3)
                            ->maxLength(1000)
                            ->columnSpanFull(),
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
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('faq_question')
                    ->label($isAr ? 'السؤال' : 'FAQ')
                    ->state(fn (FaqFeedback $record): string => (string) ($record->faq?->getTranslation('question', $isAr ? 'ar' : 'en', false)
                        ?: $record->faq?->getTranslation('question', 'en', false)
                        ?: '—'))
                    ->wrap()
                    ->limit(60),
                Tables\Columns\TextColumn::make('user.email')
                    ->label($isAr ? 'المستخدم' : 'User')
                    ->placeholder($isAr ? 'زائر' : 'Guest')
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_helpful')
                    ->label($isAr ? 'مفيدة؟' : 'Helpful?')
                    ->boolean()
                    ->sortable(),
                Tables\Columns\TextColumn::make('comment')
                    ->label($isAr ? 'التعليق' : 'Comment')
                    ->placeholder('—')
                    ->limit(50)
                    ->wrap(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label($isAr ? 'التاريخ' : 'Created At')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_helpful')
                    ->label($isAr ? 'التقييم' : 'Rating')
                    ->trueLabel($isAr ? 'مفيدة' : 'Helpful')
                    ->falseLabel($isAr ? 'غير مفيدة' : 'Not Helpful'),
                Tables\Filters\SelectFilter::make('faq_id')
                    ->label($isAr ? 'السؤال' : 'FAQ')
                    ->options(fn (): array => Faq::query()
                        ->orderBy('sort_order')
                        ->get()
                        ->mapWithKeys(fn (Faq $faq): array => [
                            $faq->id => (string) ($faq->getTranslation('question', $isAr ? 'ar' : 'en', false)
                                ?: "#{$faq->id}"),
                        ])
                        ->all()),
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
        return parent::getEloquentQuery()->with(['faq', 'user']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFaqFeedback::route('/'),
            'create' => Pages\CreateFaqFeedback::route('/create'),
            'edit' => Pages\EditFaqFeedback::route('/{record}/edit'),
        ];
    }
}
