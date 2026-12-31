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
                Forms\Components\Tabs::make('faq_tabs')
                    ->columnSpanFull()
                    ->tabs([
                        Forms\Components\Tabs\Tab::make($isAr ? 'العربية' : 'Arabic')
                            ->icon('heroicon-o-language')
                            ->schema([
                                Forms\Components\TextInput::make('question.ar')
                                    ->label($isAr ? 'السؤال (عربي)' : 'Question (Arabic)')
                                    ->required()
                                    ->maxLength(500),
                                Forms\Components\Textarea::make('answer.ar')
                                    ->label($isAr ? 'الإجابة (عربي)' : 'Answer (Arabic)')
                                    ->required()
                                    ->rows(4)
                                    ->maxLength(5000),
                            ]),
                        Forms\Components\Tabs\Tab::make('English')
                            ->icon('heroicon-o-globe-alt')
                            ->schema([
                                Forms\Components\TextInput::make('question.en')
                                    ->label($isAr ? 'السؤال (إنجليزي)' : 'Question (English)')
                                    ->required()
                                    ->maxLength(500),
                                Forms\Components\Textarea::make('answer.en')
                                    ->label($isAr ? 'الإجابة (إنجليزي)' : 'Answer (English)')
                                    ->required()
                                    ->rows(4)
                                    ->maxLength(5000),
                            ]),
                    ]),

                Forms\Components\Section::make($isAr ? 'إعدادات العرض' : 'Display Settings')
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        Forms\Components\Select::make('icon')
                            ->label($isAr ? 'الأيقونة (اختياري)' : 'Icon (optional)')
                            ->options([
                                'home_plus' => $isAr ? 'إضافة عقار (home_plus)' : 'Home Plus',
                                'edit' => $isAr ? 'تعديل (edit)' : 'Edit',
                                'refresh' => $isAr ? 'تحديث (refresh)' : 'Refresh',
                                'shield' => $isAr ? 'حماية / أمان (shield)' : 'Shield',
                                'building' => $isAr ? 'عقار / مبنى (building)' : 'Building',
                                'credit_card' => $isAr ? 'الدفع (credit_card)' : 'Credit Card',
                                'users' => $isAr ? 'حساب / مستخدم (users)' : 'Users',
                                'help' => $isAr ? 'مساعدة (help)' : 'Help',
                            ])
                            ->searchable()
                            ->nullable()
                            ->native(false),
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
            ->description($isAr ? 'اسحب الصفوف لإعادة ترتيب ظهور الأسئلة في التطبيق.' : 'Drag and drop rows to reorder FAQs in the app.')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('question_display')
                    ->label($isAr ? 'السؤال والإجابة' : 'Question & Answer')
                    ->state(fn (Faq $record): ?string => $record->getTranslation('question', $isAr ? 'ar' : 'en', false))
                    ->description(fn (Faq $record): ?string => str((string) $record->getTranslation('answer', $isAr ? 'ar' : 'en', false))->limit(75)->toString())
                    ->searchable(query: fn ($query, string $search) => $query
                        ->where('question->ar', 'LIKE', "%{$search}%")
                        ->orWhere('question->en', 'LIKE', "%{$search}%"))
                    ->weight('semibold')
                    ->wrap(),
                Tables\Columns\TextColumn::make('icon')
                    ->label($isAr ? 'الأيقونة' : 'Icon')
                    ->badge()
                    ->color('info')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('helpful_feedbacks_count')
                    ->label($isAr ? 'مفيدة' : 'Helpful')
                    ->badge()
                    ->color('success')
                    ->sortable(),
                Tables\Columns\TextColumn::make('not_helpful_feedbacks_count')
                    ->label($isAr ? 'غير مفيدة' : 'Not Helpful')
                    ->badge()
                    ->color('danger')
                    ->sortable(),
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

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()
            ->withCount([
                'feedbacks as helpful_feedbacks_count' => fn ($q) => $q->where('is_helpful', true),
                'feedbacks as not_helpful_feedbacks_count' => fn ($q) => $q->where('is_helpful', false),
            ]);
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
