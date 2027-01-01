<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EmployeePhoneChangeRequestResource\Pages;
use App\Models\Employee;
use App\Models\EmployeePhoneChangeRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeePhoneChangeRequestResource extends Resource
{
    protected static ?string $model = EmployeePhoneChangeRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-phone-arrow-up-right';

    protected static ?string $navigationGroup = 'accounts';

    protected static ?int $navigationSort = 6;

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'طلبات تغيير الهاتف' : 'Phone Change Requests';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'طلب تغيير هاتف' : 'Phone Change Request';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'ar' ? 'طلبات تغيير الهاتف' : 'Phone Change Requests';
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()
            ->where('status', EmployeePhoneChangeRequest::STATUS_PENDING)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        $isAr = app()->getLocale() === 'ar';

        return $form
            ->schema([
                Forms\Components\Section::make($isAr ? 'بيانات الطلب' : 'Request Details')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label($isAr ? 'الموظف' : 'Employee')
                            ->relationship('employee', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set): void {
                                if (! $state) {
                                    return;
                                }
                                $employee = Employee::find($state);
                                if ($employee) {
                                    $set('company_id', $employee->company_id);
                                    $set('old_mobile', $employee->mobile);
                                    $set('old_country_code', $employee->country_code);
                                }
                            }),
                        Forms\Components\Select::make('company_id')
                            ->label($isAr ? 'الشركة' : 'Company')
                            ->relationship('company', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('requested_by')
                            ->label($isAr ? 'مقدّم الطلب' : 'Requested By')
                            ->relationship('requester', 'email')
                            ->searchable()
                            ->preload()
                            ->default(fn () => auth()->id())
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->label($isAr ? 'الحالة' : 'Status')
                            ->options([
                                EmployeePhoneChangeRequest::STATUS_PENDING => $isAr ? 'قيد المراجعة' : 'Pending',
                                EmployeePhoneChangeRequest::STATUS_APPROVED => $isAr ? 'مقبول' : 'Approved',
                                EmployeePhoneChangeRequest::STATUS_REJECTED => $isAr ? 'مرفوض' : 'Rejected',
                            ])
                            ->default(EmployeePhoneChangeRequest::STATUS_PENDING)
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('old_country_code')
                            ->label($isAr ? 'كود الدولة القديم' : 'Old Country Code')
                            ->maxLength(10),
                        Forms\Components\TextInput::make('old_mobile')
                            ->label($isAr ? 'الرقم القديم' : 'Old Mobile')
                            ->required()
                            ->maxLength(20),
                        Forms\Components\TextInput::make('new_country_code')
                            ->label($isAr ? 'كود الدولة الجديد' : 'New Country Code')
                            ->default('+20')
                            ->required()
                            ->maxLength(10),
                        Forms\Components\TextInput::make('new_mobile')
                            ->label($isAr ? 'الرقم الجديد' : 'New Mobile')
                            ->required()
                            ->maxLength(20),
                        Forms\Components\TextInput::make('new_whatsapp_country_code')
                            ->label($isAr ? 'كود واتساب الجديد' : 'New WhatsApp Country Code')
                            ->maxLength(10),
                        Forms\Components\TextInput::make('new_whatsapp')
                            ->label($isAr ? 'واتساب الجديد' : 'New WhatsApp')
                            ->maxLength(20),
                        Forms\Components\Textarea::make('rejection_reason')
                            ->label($isAr ? 'سبب الرفض' : 'Rejection Reason')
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
                Tables\Columns\TextColumn::make('employee.name')
                    ->label($isAr ? 'الموظف' : 'Employee')
                    ->searchable()
                    ->weight('semibold')
                    ->limit(24)
                    ->tooltip(fn (EmployeePhoneChangeRequest $record): ?string => $record->employee?->name)
                    ->description(fn (EmployeePhoneChangeRequest $record): ?string => $record->company?->name
                        ? str($record->company->name)->limit(28)->toString()
                        : null),
                Tables\Columns\TextColumn::make('new_mobile')
                    ->label($isAr ? 'الرقم الجديد' : 'New Mobile')
                    ->formatStateUsing(fn (EmployeePhoneChangeRequest $record): string => trim(($record->new_country_code ?? '') . ' ' . $record->new_mobile))
                    ->description(fn (EmployeePhoneChangeRequest $record): string => ($isAr ? 'القديم: ' : 'Old: ') . trim(($record->old_country_code ?? '') . ' ' . $record->old_mobile))
                    ->copyable()
                    ->weight('semibold'),
                Tables\Columns\TextColumn::make('status')
                    ->label($isAr ? 'الحالة' : 'Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        EmployeePhoneChangeRequest::STATUS_APPROVED => 'success',
                        EmployeePhoneChangeRequest::STATUS_REJECTED => 'danger',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        EmployeePhoneChangeRequest::STATUS_APPROVED => $isAr ? 'مقبول' : 'Approved',
                        EmployeePhoneChangeRequest::STATUS_REJECTED => $isAr ? 'مرفوض' : 'Rejected',
                        default => $isAr ? 'قيد المراجعة' : 'Pending',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label($isAr ? 'تاريخ الطلب' : 'Requested At')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('reviewed_at')
                    ->label($isAr ? 'تاريخ المراجعة' : 'Reviewed At')
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label($isAr ? 'الحالة' : 'Status')
                    ->options([
                        EmployeePhoneChangeRequest::STATUS_PENDING => $isAr ? 'قيد المراجعة' : 'Pending',
                        EmployeePhoneChangeRequest::STATUS_APPROVED => $isAr ? 'مقبول' : 'Approved',
                        EmployeePhoneChangeRequest::STATUS_REJECTED => $isAr ? 'مرفوض' : 'Rejected',
                    ]),
                Tables\Filters\SelectFilter::make('company_id')
                    ->label($isAr ? 'الشركة' : 'Company')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('approve')
                        ->label($isAr ? 'قبول' : 'Approve')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->visible(fn (EmployeePhoneChangeRequest $record): bool => $record->status === EmployeePhoneChangeRequest::STATUS_PENDING)
                        ->action(function (EmployeePhoneChangeRequest $record) use ($isAr): void {
                            try {
                                DB::transaction(function () use ($record): void {
                                    $employee = $record->employee;
                                    if (! $employee) {
                                        throw ValidationException::withMessages([
                                            'employee_id' => [__('Employee not found')],
                                        ]);
                                    }

                                    $updateData = [
                                        'mobile' => $record->new_mobile,
                                        'country_code' => $record->new_country_code,
                                    ];
                                    if (! is_null($record->new_whatsapp)) {
                                        $updateData['whatsapp'] = $record->new_whatsapp;
                                    }
                                    if (! is_null($record->new_whatsapp_country_code)) {
                                        $updateData['whatsapp_country_code'] = $record->new_whatsapp_country_code;
                                    }

                                    $employee->update($updateData);
                                    $employee->user?->update(['mobile' => $record->new_mobile]);

                                    $record->update([
                                        'status' => EmployeePhoneChangeRequest::STATUS_APPROVED,
                                        'reviewed_by' => auth()->id(),
                                        'reviewed_at' => now(),
                                        'rejection_reason' => null,
                                    ]);
                                });

                                Notification::make()
                                    ->title($isAr ? 'تم قبول الطلب وتحديث رقم الموظف' : 'Request approved and phone updated')
                                    ->success()
                                    ->send();
                            } catch (\Throwable $e) {
                                Notification::make()
                                    ->title($e->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),
                    Tables\Actions\Action::make('reject')
                        ->label($isAr ? 'رفض' : 'Reject')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->visible(fn (EmployeePhoneChangeRequest $record): bool => $record->status === EmployeePhoneChangeRequest::STATUS_PENDING)
                        ->form([
                            Forms\Components\Textarea::make('rejection_reason')
                                ->label($isAr ? 'سبب الرفض' : 'Rejection Reason')
                                ->required()
                                ->rows(3)
                                ->maxLength(1000),
                        ])
                        ->action(function (EmployeePhoneChangeRequest $record, array $data) use ($isAr): void {
                            $record->update([
                                'status' => EmployeePhoneChangeRequest::STATUS_REJECTED,
                                'reviewed_by' => auth()->id(),
                                'reviewed_at' => now(),
                                'rejection_reason' => $data['rejection_reason'],
                            ]);

                            Notification::make()
                                ->title($isAr ? 'تم رفض الطلب' : 'Request rejected')
                                ->warning()
                                ->send();
                        }),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ]),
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
        return parent::getEloquentQuery()->with(['employee', 'company', 'requester', 'reviewer']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmployeePhoneChangeRequests::route('/'),
            'create' => Pages\CreateEmployeePhoneChangeRequest::route('/create'),
            'edit' => Pages\EditEmployeePhoneChangeRequest::route('/{record}/edit'),
        ];
    }
}
