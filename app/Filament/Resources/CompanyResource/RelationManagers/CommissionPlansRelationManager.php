<?php

namespace App\Filament\Resources\CompanyResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CommissionPlansRelationManager extends RelationManager
{
    protected static string $relationship = 'commissionPlans';

    protected static ?string $icon = 'heroicon-o-banknotes';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return app()->getLocale() === 'ar' ? 'خطط العمولات' : 'Commission Plans';
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->commissionPlans()->count();
    }

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        return 'success';
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\TextInput::make('months')
                    ->label($isAr ? 'عدد الشهور' : 'Duration (Months)')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->maxValue(120),
                Forms\Components\TextInput::make('commission_percentage')
                    ->label($isAr ? 'نسبة العمولة (%)' : 'Commission Percentage (%)')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->maxValue(100)
                    ->suffix('%'),
                Forms\Components\Toggle::make('is_active')
                    ->label($isAr ? 'مفعلة' : 'Active')
                    ->default(true)
                    ->inline(false),
            ]);
    }

    public function table(Table $table): Table
    {
        $isAr = app()->getLocale() === 'ar';

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                Tables\Columns\TextColumn::make('months')
                    ->label($isAr ? 'المدة' : 'Duration')
                    ->formatStateUsing(fn ($state): string => $isAr ? "{$state} شهر" : "{$state} months")
                    ->badge()
                    ->color('primary')
                    ->sortable(),
                Tables\Columns\TextColumn::make('commission_percentage')
                    ->label($isAr ? 'نسبة العمولة' : 'Commission')
                    ->formatStateUsing(fn ($state): string => rtrim(rtrim(number_format((float) $state, 2), '0'), '.') . '%')
                    ->badge()
                    ->color('success')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label($isAr ? 'مفعلة' : 'Active')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label($isAr ? 'تاريخ الإضافة' : 'Created At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label($isAr ? 'إضافة خطة عمولة' : 'Add Commission Plan'),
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
            ->emptyStateHeading($isAr ? 'لا توجد خطط عمولات مضافة' : 'No commission plans yet')
            ->emptyStateDescription($isAr ? 'أضف خطط العمولة حسب مدة العقد لهذه الشركة.' : 'Add contract-duration commission plans for this company.')
            ->emptyStateIcon('heroicon-o-banknotes')
            ->defaultSort('months', 'asc');
    }
}
