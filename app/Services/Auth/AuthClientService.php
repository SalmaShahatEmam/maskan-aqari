<?php

namespace App\Services\Auth;

use App\Enum\IdentityTypeEnum;
use App\Enum\ProviderApprovalStatusEnum;
use App\Enum\PublicIdentityTypeEnum;
use App\Enum\UserStatusEnum;
use App\Enum\UserTypeEnum;
use App\Models\AuthenticatableOtp;
use App\Models\Broker;
use App\Models\Company;
use App\Models\Owner;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AdminNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class AuthClientService extends AuthAbstract
{
    public function __construct()
    {
        parent::__construct(new User());
    }

    public function deleteAccount(Request $request): JsonResponse
    {
        $user = $request->user();
        DB::beginTransaction();
        $user->tokens()->delete();
        if ($user->delete()) {
            DB::commit();
            return $this->respondWithSuccess(__('Deleted Successfully'));
        }
        DB::rollBack();
        return $this->setStatusCode(400)->respondWithError(__('Failed Operation'));
    }

    public function register(FormRequest $request, $abilities = null)
    {
        $validated = $request->validated();

        return DB::transaction(function () use ($request, $validated, $abilities) {
            $userData = Arr::except($validated, ['image', 'password_confirmation']);
            $userData['type'] = UserTypeEnum::INDIVIDUAL;
            $userData['status'] = UserStatusEnum::ACTIVE;
            $userData['is_active'] = 1;

            $user = User::create($userData);

            if ($request->hasFile('image')) {
                uploadImage('client-image', $request->file('image'), $user);
            }

            $this->assignRoleBySlug($user, Role::ROLE_INDIVIDUAL, 'Individual', 'مستخدم فردي');

            $user->access_token = $user->createToken('snctumToken', $abilities ?? [], now()->addHours(1))->plainTextToken;
            $this->handelMobileOTP($user);

            return $user->load(['roles', 'city']);
        });
    }

    public function registerByEmail(FormRequest $request, $abilities = null): User
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated, $abilities) {
            $user = User::create([
                'email' => $validated['email'],
                'password' => $validated['password'],
                'type' => $validated['type'],
                'status' => UserStatusEnum::ACTIVE,
                'is_active' => 1,
                'email_verified_at' => null,
            ]);

            $user->OTP = '123456';
            $user->OTPTokens()->save(new AuthenticatableOtp([
                'code' => '123456',
                'purpose' => AuthenticatableOtp::PURPOSE_EMAIL_VERIFICATION,
            ]));

            $user->access_token = $user->createToken('snctumToken', $abilities ?? [], now()->addHours(1))->plainTextToken;

            return $user;
        });

        return $user->load(['roles']);
    }

    public function forgetPasswordByEmail(FormRequest $request): ?User
    {
        $validated = $request->validated();

        $user = User::where('email', $validated['email'])->first();

        if (! $user) {
            return null;
        }

        return $this->handelMailOTP($user, AuthenticatableOtp::PURPOSE_PASSWORD_RESET);
    }

    public function resetPasswordWithOtp(FormRequest $request): void
    {
        $validated = $request->validated();
        $email = strtolower($validated['email']);

        $user = User::where('email', $validated['email'])->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'reset_token' => [__('Invalid or expired reset token')],
            ]);
        }

        $record = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->first();

        if (! $record || ! Hash::check($validated['reset_token'], $record->token)) {
            throw ValidationException::withMessages([
                'reset_token' => [__('Invalid or expired reset token')],
            ]);
        }

        if (Carbon::parse($record->created_at)->addMinutes(self::PASSWORD_RESET_TOKEN_EXPIRATION_MINUTES)->isPast()) {
            DB::table('password_reset_tokens')
                ->where('email', $email)
                ->delete();

            throw ValidationException::withMessages([
                'reset_token' => [__('Reset token expired')],
            ]);
        }

        DB::transaction(function () use ($user, $email, $validated) {
            $lockedRecord = DB::table('password_reset_tokens')
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if (! $lockedRecord || ! Hash::check($validated['reset_token'], $lockedRecord->token)) {
                throw ValidationException::withMessages([
                    'reset_token' => [__('Invalid or expired reset token')],
                ]);
            }

            if (Carbon::parse($lockedRecord->created_at)->addMinutes(self::PASSWORD_RESET_TOKEN_EXPIRATION_MINUTES)->isPast()) {
                throw ValidationException::withMessages([
                    'reset_token' => [__('Reset token expired')],
                ]);
            }

            DB::table('password_reset_tokens')
                ->where('email', $email)
                ->delete();

            $user->tokens()->delete();
            $user->update([
                'password' => $validated['password'],
            ]);
        });
    }

    public function brokerCreateAccount(FormRequest $request): Broker
    {
        $user = $request->user();

        if ($user->broker()->exists()) {
            throw ValidationException::withMessages([
                'broker' => [__('Broker account already exists')],
            ]);
        }

        $validated = $request->validated();

        return DB::transaction(function () use ($request, $user, $validated) {
            $broker = Broker::create([
                'user_id' => $user->id,
                'name' => $validated['name'],
                'mobile' => $validated['mobile'],
                'country_code' => $validated['country_code'],
                'whatsapp' => $validated['whatsapp'],
                'whatsapp_country_code' => $validated['whatsapp_country_code'],
                'email' => $validated['email'] ?? null,
                'identity_type' => $validated['identity_type'],
                'public_identity_type' => $validated['public_identity_type'],
                'display_name' => $validated['public_identity_type'] === PublicIdentityTypeEnum::REAL->value
                    ? $validated['name']
                    : $validated['display_name'],
                'approval_status' => ProviderApprovalStatusEnum::REVIEW,
                'is_active' => true,
            ]);

            if ($validated['identity_type'] === IdentityTypeEnum::NATIONAL_ID->value) {
                if ($request->hasFile('identity_front')) {
                    $broker->addMediaFromRequest('identity_front')->toMediaCollection('identity_front');
                }
                if ($request->hasFile('identity_back')) {
                    $broker->addMediaFromRequest('identity_back')->toMediaCollection('identity_back');
                }
            } elseif ($validated['identity_type'] === IdentityTypeEnum::PASSPORT->value) {
                if ($request->hasFile('passport')) {
                    $broker->addMediaFromRequest('passport')->toMediaCollection('passport');
                }
            }

            if ($request->hasFile('public_logo')) {
                $broker->addMediaFromRequest('public_logo')->toMediaCollection('public_logo');
            }

            $user->update(['type' => UserTypeEnum::BROKER]);
            $this->assignRoleBySlug($user, Role::ROLE_BROKER, 'Broker', 'بروكر');

            // ... بعد إنشاء $broker وخروجك من DB::transaction()
$admins = User::where('type', UserTypeEnum::ADMIN)->get();

Notification::send($admins, new AdminNotification([
    'title' => [
        'ar' => 'طلب تسجيل بروكر جديد',
        'en' => 'New Broker Registration Request',
    ],
    'body' => [
        'ar' => "تم تسجيل بروكر جديد: {$broker->name}",
        'en' => "A new broker registered: {$broker->name}",
    ],
    'id' => $broker->id,
    'type' => 'broker',
], ['database'])); // أو ['mail', 'database'] لو عايزة إيميل كمان
            return $broker->load(['user.roles']);
        });
    }

    public function companyCreateAccount(FormRequest $request): Company
    {
        $user = $request->user();

        if ($user->ownedCompany()->exists() || !is_null($user->company_id)) {
            throw ValidationException::withMessages([
                'company' => [__('Company account already exists')],
            ]);
        }

        $validated = $request->validated();

        return DB::transaction(function () use ($request, $user, $validated) {
            $identityType = $validated['identity_type'] ?? null;

            $company = Company::create([
                'owner_id' => $user->id,
                'name' => $validated['name'],
                'mobile' => $validated['mobile'],
                'country_code' => $validated['country_code'],
                'whatsapp' => $validated['whatsapp'],
                'whatsapp_country_code' => $validated['whatsapp_country_code'],
                'email' => $user->email,
                'address' => $validated['address'] ?? null,
                'identity_type' => $identityType,
                'approval_status' => ProviderApprovalStatusEnum::REVIEW,
                'is_active' => true,
            ]);

            if ($request->hasFile('commercial_register')) {
                $company->addMediaFromRequest('commercial_register')->toMediaCollection('commercial_register');
            }
            if ($request->hasFile('tax_card')) {
                $company->addMediaFromRequest('tax_card')->toMediaCollection('tax_card');
            }

            if ($identityType === IdentityTypeEnum::NATIONAL_ID->value) {
                if ($request->hasFile('identity_front')) {
                    $company->addMediaFromRequest('identity_front')->toMediaCollection('identity_front');
                }
                if ($request->hasFile('identity_back')) {
                    $company->addMediaFromRequest('identity_back')->toMediaCollection('identity_back');
                }
            } elseif ($identityType === IdentityTypeEnum::PASSPORT->value) {
                if ($request->hasFile('passport')) {
                    $company->addMediaFromRequest('passport')->toMediaCollection('passport');
                }
            }

            $user->update([
                'type' => UserTypeEnum::COMPANY_OWNER,
                'company_id' => $company->id,
            ]);

            $this->assignRoleBySlug($user, Role::ROLE_COMPANY_OWNER, 'Company Owner', 'مالك شركة');

            return $company->load(['owner.roles']);
        });
    }

    public function ownerCreateAccount(FormRequest $request): Owner
    {
        $user = $request->user();

        if ($user->owner()->exists()) {
            throw ValidationException::withMessages([
                'owner' => [__('Owner account already exists')],
            ]);
        }

        $validated = $request->validated();

        return DB::transaction(function () use ($request, $user, $validated) {
            $owner = Owner::create([
                'user_id' => $user->id,
                'name' => $validated['name'],
                'mobile' => $validated['mobile'],
                'country_code' => $validated['country_code'],
                'whatsapp' => $validated['whatsapp'],
                'whatsapp_country_code' => $validated['whatsapp_country_code'],
                'email' => $validated['email'] ?? null,
                'identity_type' => $validated['identity_type'],
                'approval_status' => ProviderApprovalStatusEnum::REVIEW,
                'is_active' => true,
            ]);

            if ($validated['identity_type'] === IdentityTypeEnum::NATIONAL_ID->value) {
                if ($request->hasFile('identity_front')) {
                    $owner->addMediaFromRequest('identity_front')->toMediaCollection('identity_front');
                }
                if ($request->hasFile('identity_back')) {
                    $owner->addMediaFromRequest('identity_back')->toMediaCollection('identity_back');
                }
            } elseif ($validated['identity_type'] === IdentityTypeEnum::PASSPORT->value) {
                if ($request->hasFile('passport')) {
                    $owner->addMediaFromRequest('passport')->toMediaCollection('passport');
                }
            }

            $user->update(['type' => UserTypeEnum::OWNER]);
            $this->assignRoleBySlug($user, Role::ROLE_OWNER, 'Owner', 'مالك عقار');

            return $owner->load(['user.roles']);
        });
    }

    public function brokerRegister(FormRequest $request, $abilities = null): User
    {
        $validated = $request->validated();

        return DB::transaction(function () use ($request, $validated, $abilities) {
            $userData = Arr::except($validated, [
                'image',
                'identity_front',
                'identity_back',
                'public_logo',
                'password_confirmation',
            ]);
            $userData['type'] = UserTypeEnum::BROKER;
            $userData['status'] = UserStatusEnum::PENDING;
            $userData['approval_status'] = ProviderApprovalStatusEnum::REVIEW;
            $userData['is_active'] = 1;

            if (($userData['public_identity_type'] ?? null) === 'real') {
                $userData['display_name'] = $userData['name'];
            }

            $user = User::create($userData);

            if ($request->hasFile('identity_front')) {
                uploadImage('identity_front', $request->file('identity_front'), $user);
            }

            if ($request->hasFile('identity_back')) {
                uploadImage('identity_back', $request->file('identity_back'), $user);
            }

            if ($request->hasFile('public_logo')) {
                uploadImage('public_logo', $request->file('public_logo'), $user);
            }

            if ($request->hasFile('image')) {
                uploadImage('avatar', $request->file('image'), $user);
            }

            $this->assignRoleBySlug($user, Role::ROLE_BROKER, 'Broker', 'بروكر');

            $user->access_token = $user->createToken('snctumToken', $abilities ?? [], now()->addHours(1))->plainTextToken;
            $this->handelMobileOTP($user);

            return $user->load(['roles', 'city', 'location']);
        });
    }

    public function companyRegister(FormRequest $request, $abilities = null): User
    {
        $validated = $request->validated();

        return DB::transaction(function () use ($request, $validated, $abilities) {
            $owner = User::create([
                'name' => $validated['name'] ?? $validated['company_name'],
                'mobile' => $validated['mobile'],
                'country_code' => $validated['country_code'],
                'iso_code' => $validated['iso_code'] ?? null,
                'whatsapp' => $validated['whatsapp'],
                'whatsapp_country_code' => $validated['whatsapp_country_code'],
                'email' => $validated['email'],
                'city_id' => $validated['city_id'] ?? null,
                'location_id' => $validated['location_id'] ?? null,
                'address' => $validated['address'],
                'password' => $validated['password'],
                'type' => UserTypeEnum::COMPANY_OWNER,
                'status' => UserStatusEnum::ACTIVE,
                'is_active' => 1,
            ]);

            $company = Company::create([
                'owner_id' => $owner->id,
                'name' => $validated['company_name'],
                'mobile' => $validated['mobile'],
                'country_code' => $validated['country_code'],
                'iso_code' => $validated['iso_code'] ?? null,
                'whatsapp' => $validated['whatsapp'],
                'whatsapp_country_code' => $validated['whatsapp_country_code'],
                'email' => $validated['email'],
                'city_id' => $validated['city_id'] ?? null,
                'location_id' => $validated['location_id'] ?? null,
                'address' => $validated['address'],
                'approval_status' => ProviderApprovalStatusEnum::REVIEW,
                'is_active' => true,
            ]);

            $owner->update(['company_id' => $company->id]);

            if ($request->hasFile('commercial_register')) {
                uploadImage('commercial_register', $request->file('commercial_register'), $company);
            }
            if ($request->hasFile('tax_card')) {
                uploadImage('tax_card', $request->file('tax_card'), $company);
            }
            if ($request->hasFile('identity_proof')) {
                uploadImage('identity_proof', $request->file('identity_proof'), $company);
            }
            if ($request->hasFile('logo')) {
                uploadImage('logo', $request->file('logo'), $company);
            }

            $this->assignRoleBySlug($owner, Role::ROLE_COMPANY_OWNER, 'Company Owner', 'مالك شركة');

            $owner->access_token = $owner->createToken('snctumToken', $abilities ?? [], now()->addHours(1))->plainTextToken;
            $this->handelMobileOTP($owner);

            return $owner->load(['roles', 'company.city', 'company.location', 'city', 'location']);
        });
    }

    public function createCompanyEmployee(FormRequest $request): User
    {
        $owner = $request->user();
        $validated = $request->validated();

        return DB::transaction(function () use ($request, $owner, $validated) {
            $employeeData = Arr::except($validated, ['image']);
            $employeeData['company_id'] = $owner->company_id;
            $employeeData['type'] = UserTypeEnum::COMPANY_EMPLOYEE;
            $employeeData['status'] = UserStatusEnum::PENDING;
            $employeeData['is_active'] = 0;

            $employee = User::create($employeeData);

            if ($request->hasFile('image')) {
                uploadImage('avatar', $request->file('image'), $employee);
            }

            $this->assignRoleBySlug($employee, Role::ROLE_COMPANY_EMPLOYEE, 'Company Employee', 'موظف شركة');

            $this->handelMobileOTP($employee);

            return $employee->load('roles');
        });
    }

    public function activateCompanyEmployee(FormRequest $request): User
    {
        $employee = User::where('mobile', $request->mobile)
            ->where('type', UserTypeEnum::COMPANY_EMPLOYEE)
            ->with('latestOTPToken')
            ->firstOrFail();

        if ($employee->status !== UserStatusEnum::PENDING) {
            throw ValidationException::withMessages([
                'mobile' => [__('Account already activated')],
            ]);
        }

        if (is_null($employee->latestOTPToken)) {
            throw ValidationException::withMessages([
                'code' => [__('Failed Operation')],
            ]);
        }

        if ($request->code != $employee->latestOTPToken->code) {
            throw ValidationException::withMessages([
                'code' => [__('Code Not Matched')],
            ]);
        }

        if (!$employee->latestOTPToken->isValid()) {
            throw ValidationException::withMessages([
                'code' => [__('Code Expired')],
            ]);
        }

        DB::transaction(function () use ($employee, $request) {
            $employee->latestOTPToken->update(['active' => false]);
            $employee->update([
                'password' => $request->password,
                'status' => UserStatusEnum::ACTIVE,
                'is_active' => 1,
                'email_verified_at' => now(),
            ]);
        });

        $employee->access_token = $employee->createToken('snctumToken', [], now()->addMonths(3))->plainTextToken;

        return $employee->fresh(['roles', 'company']);
    }

    public function activateEmployeeIfPending(User $user): void
    {
        if ($user->type !== UserTypeEnum::COMPANY_EMPLOYEE) {
            return;
        }

        $user->loadMissing('employee');

        $isPending = $user->status === UserStatusEnum::PENDING
            || ($user->employee && $user->employee->status === UserStatusEnum::PENDING);

        if (!$isPending) {
            return;
        }

        DB::transaction(function () use ($user): void {
            if ($user->status === UserStatusEnum::PENDING) {
                $user->update([
                    'status' => UserStatusEnum::ACTIVE,
                    'is_active' => 1,
                ]);
            }

            if ($user->employee && $user->employee->status === UserStatusEnum::PENDING) {
                $user->employee->update([
                    'status' => UserStatusEnum::ACTIVE,
                    'is_active' => true,
                ]);
            }
        });
    }

    public function resendEmployeeInvitation(User $owner, int $employeeId): User
    {
        $employee = User::where('id', $employeeId)
            ->where('company_id', $owner->company_id)
            ->where('type', UserTypeEnum::COMPANY_EMPLOYEE)
            ->firstOrFail();

        if ($employee->status !== UserStatusEnum::PENDING) {
            throw ValidationException::withMessages([
                'employee' => [__('Employee invitation already accepted')],
            ]);
        }

        return $this->handelMobileOTP($employee);
    }

    protected function assignRoleBySlug(User $user, string $slug, string $nameEn, string $nameAr): void
    {
        $role = Role::firstOrCreate(
            [
                'slug' => $slug,
                'guard_name' => 'api',
            ],
            [
                'name' => [
                    'en' => $nameEn,
                    'ar' => $nameAr,
                ],
            ]
        );

        $user->syncRoles([$role]);
    }
}
