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
                Forms\Components\Tabs::make('privacy_tabs')
                    ->columnSpanFull()
                    ->tabs([
                        Forms\Components\Tabs\Tab::make($isAr ? 'العربية' : 'Arabic')
                            ->icon('heroicon-o-language')
                            ->schema([
                                Forms\Components\TextInput::make('title.ar')
                                    ->label($isAr ? 'العنوان (عربي)' : 'Title (Arabic)')
                                    ->placeholder('1. مقدمة')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\Textarea::make('content.ar')
                                    ->label($isAr ? 'المحتوى (عربي)' : 'Content (Arabic)')
                                    ->required()
                                    ->rows(6)
                                    ->maxLength(10000),
                            ]),
                        Forms\Components\Tabs\Tab::make('English')
                            ->icon('heroicon-o-globe-alt')
                            ->schema([
                                Forms\Components\TextInput::make('title.en')
                                    ->label($isAr ? 'العنوان (إنجليزي)' : 'Title (English)')
                                    ->placeholder('1. Introduction')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\Textarea::make('content.en')
                                    ->label($isAr ? 'المحتوى (إنجليزي)' : 'Content (English)')
                                    ->required()
                                    ->rows(6)
                                    ->maxLength(10000),
                            ]),
                    ]),

                Forms\Components\Section::make($isAr ? 'إعدادات العرض' : 'Display Settings')
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        Forms\Components\Select::make('icon')
                            ->label($isAr ? 'الأيقونة (اختياري)' : 'Icon (optional)')
                            ->options([
                                'file_text' => $isAr ? 'مستند نصي (file_text)' : 'Document',
                                'database' => $isAr ? 'بيانات (database)' : 'Database',
                                'lock' => $isAr ? 'أمان / تشفير (lock)' : 'Lock',
                                'share' => $isAr ? 'مشاركة (share)' : 'Share',
                                'shield' => $isAr ? 'حماية (shield)' : 'Shield',
                                'eye' => $isAr ? 'خصوصية (eye)' : 'Privacy',
                                'mail' => $isAr ? 'تواصل (mail)' : 'Contact',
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
            ->description($isAr ? 'اسحب الصفوف لإعادة ترتيب ظهور بنود السياسة.' : 'Drag and drop rows to reorder privacy policy sections.')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('title_display')
                    ->label($isAr ? 'البند' : 'Section')
                    ->state(fn (PrivacyPolicySection $record): ?string => $record->getTranslation('title', $isAr ? 'ar' : 'en', false))
                    ->description(fn (PrivacyPolicySection $record): ?string => str((string) $record->getTranslation('content', $isAr ? 'ar' : 'en', false))->limit(80)->toString())
                    ->searchable(query: fn ($query, string $search) => $query
                        ->where('title->ar', 'LIKE', "%{$search}%")
                        ->orWhere('title->en', 'LIKE', "%{$search}%"))
                    ->weight('semibold')
                    ->wrap(),
                Tables\Columns\TextColumn::make('icon')
                    ->label($isAr ? 'الأيقونة' : 'Icon')
                    ->badge()
                    ->color('info')
                    ->placeholder('—')
                    ->toggleable(),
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
            ->headerActions([
                Tables\Actions\Action::make('previewAll')
                    ->label($isAr ? 'معاينة السياسة كاملة' : 'Preview Full Policy')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading($isAr ? 'معاينة سياسة الخصوصية' : 'Privacy Policy Preview')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel($isAr ? 'إغلاق' : 'Close')
                    ->modalContent(fn () => view('filament.privacy.preview', [
                        'sections' => PrivacyPolicySection::query()
                            ->where('is_active', true)
                            ->orderBy('sort_order')
                            ->get(),
                    ])),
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
