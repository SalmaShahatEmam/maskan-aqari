<?php

namespace App\Filament\Resources\CompanyResource\RelationManagers;

use App\Enum\UserStatusEnum;
use App\Filament\Resources\UserResource;
use App\Models\Employee;
use App\Models\Role;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class EmployeesRelationManager extends RelationManager
{
    protected static string $relationship = 'companyEmployees';

    protected static ?string $icon = 'heroicon-o-users';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return app()->getLocale() === 'ar' ? 'موظفو الشركة' : 'Company Employees';
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->companyEmployees()->count();
    }

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        return 'info';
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
                Forms\Components\TextInput::make('name')
                    ->label($isAr ? 'اسم الموظف' : 'Employee Name')
                    ->required()
                    ->maxLength(190),
                Forms\Components\TextInput::make('email')
                    ->label($isAr ? 'البريد الإلكتروني' : 'Email')
                    ->email()
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('country_code')
                    ->label($isAr ? 'كود الدولة' : 'Country Code')
                    ->default('+20')
                    ->maxLength(10),
                Forms\Components\TextInput::make('mobile')
                    ->label($isAr ? 'رقم الجوال' : 'Mobile')
                    ->tel()
                    ->required()
                    ->maxLength(20),
                Forms\Components\TextInput::make('whatsapp_country_code')
                    ->label($isAr ? 'كود الواتساب' : 'WhatsApp Code')
                    ->default('+20')
                    ->maxLength(10),
                Forms\Components\TextInput::make('whatsapp')
                    ->label($isAr ? 'رقم الواتساب' : 'WhatsApp')
                    ->tel()
                    ->nullable()
                    ->maxLength(20),
                Forms\Components\Select::make('role_slug')
                    ->label($isAr ? 'الدور الوظيفي' : 'Role')
                    ->options(self::roleOptions())
                    ->default(Role::ROLE_COMPANY_EMPLOYEE)
                    ->required()
                    ->native(false),
                Forms\Components\Select::make('status')
                    ->label($isAr ? 'الحالة' : 'Status')
                    ->options(self::statusOptions())
                    ->default(UserStatusEnum::ACTIVE)
                    ->native(false),
                Forms\Components\Toggle::make('is_active')
                    ->label($isAr ? 'مفعل' : 'Active')
                    ->default(true)
                    ->inline(false),
            ]);
    }

    public function table(Table $table): Table
    {
        $isAr = app()->getLocale() === 'ar';

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['user'])
                ->withCount('properties')
                ->withoutGlobalScopes([SoftDeletingScope::class]))
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label($isAr ? 'الاسم' : 'Name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (Employee $record): ?string => $record->email),
                Tables\Columns\TextColumn::make('mobile')
                    ->label($isAr ? 'الجوال' : 'Mobile')
                    ->formatStateUsing(fn (?string $state, Employee $record): string => filled($state)
                        ? trim(($record->country_code ? $record->country_code . ' ' : '') . $state)
                        : '—')
                    ->extraAttributes(['dir' => 'ltr', 'class' => 'maskan-phone'])
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('whatsapp')
                    ->label($isAr ? 'الواتساب' : 'WhatsApp')
                    ->formatStateUsing(fn (?string $state, Employee $record): string => filled($state)
                        ? trim(($record->whatsapp_country_code ? $record->whatsapp_country_code . ' ' : '') . $state)
                        : '—')
                    ->extraAttributes(['dir' => 'ltr', 'class' => 'maskan-phone'])
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('role_slug')
                    ->label($isAr ? 'الدور' : 'Role')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => self::roleOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        Role::ROLE_COMPANY_MANAGER => 'warning',
                        Role::ROLE_COMPANY_EMPLOYEE => 'info',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label($isAr ? 'الحالة' : 'Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => self::statusOptions()[$state] ?? (string) ($state ?: '—'))
                    ->color(fn (?string $state): string => match ($state) {
                        UserStatusEnum::ACTIVE => 'success',
                        UserStatusEnum::PENDING => 'warning',
                        UserStatusEnum::SUSPENDED, UserStatusEnum::REJECTED => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('properties_count')
                    ->label($isAr ? 'العقارات' : 'Properties')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label($isAr ? 'مفعل' : 'Active')
                    ->sortable(),
                Tables\Columns\TextColumn::make('invitation_sent_at')
                    ->label($isAr ? 'تاريخ الدعوة' : 'Invited At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role_slug')
                    ->label($isAr ? 'الدور' : 'Role')
                    ->options(self::roleOptions()),
                Tables\Filters\SelectFilter::make('status')
                    ->label($isAr ? 'الحالة' : 'Status')
                    ->options(self::statusOptions()),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label($isAr ? 'مفعل' : 'Active'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('viewUser')
                        ->label($isAr ? 'حساب المستخدم' : 'User Account')
                        ->icon('heroicon-o-user-circle')
                        ->visible(fn (Employee $record): bool => filled($record->user_id))
                        ->url(fn (Employee $record): string => UserResource::getUrl('view', ['record' => $record->user_id])),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading($isAr ? 'لا يوجد موظفون في هذه الشركة بعد' : 'No employees in this company yet')
            ->emptyStateDescription($isAr ? 'سيظهر هنا جميع الموظفين والمديرين التابعين لهذه الشركة.' : 'All managers and employees belonging to this company will appear here.')
            ->emptyStateIcon('heroicon-o-users')
            ->defaultSort('id', 'desc');
    }

    /**
     * @return array<string, string>
     */
    private static function roleOptions(): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            Role::ROLE_COMPANY_MANAGER => $isAr ? 'مدير شركة' : 'Company Manager',
            Role::ROLE_COMPANY_EMPLOYEE => $isAr ? 'موظف شركة' : 'Company Employee',
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function statusOptions(): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            UserStatusEnum::ACTIVE => $isAr ? 'نشط' : 'Active',
            UserStatusEnum::PENDING => $isAr ? 'قيد التفعيل' : 'Pending',
            UserStatusEnum::SUSPENDED => $isAr ? 'موقوف' : 'Suspended',
            UserStatusEnum::REJECTED => $isAr ? 'مرفوض' : 'Rejected',
        ];
    }
}
