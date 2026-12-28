<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Enum\ProviderApprovalStatusEnum;
use App\Enum\UserStatusEnum;
use App\Enum\UserTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Auth\ActivateCompanyEmployeeRequest;
use App\Http\Requests\Api\Auth\BrokerRegisterRequest;
use App\Http\Requests\Api\Auth\ChangeMobileRequest;
use App\Http\Requests\Api\Auth\ChangePasswordRequest;
use App\Http\Requests\Api\Auth\CompanyRegisterRequest;
use App\Http\Requests\Api\Auth\ForgetPasswordEmailRequest;
use App\Http\Requests\Api\Auth\ForgetPasswordRequest;
use App\Http\Requests\Api\Auth\LoginClientRequest;
use App\Http\Requests\Api\Auth\LoginRequest;
use App\Http\Requests\Api\Auth\RegisterClientRequest;
use App\Http\Requests\Api\Auth\RegisterRequest;
use App\Http\Requests\Api\Auth\ResetPasswordRequest;
use App\Http\Requests\Api\Auth\ResetPasswordWithOtpRequest;
use App\Http\Requests\Api\Auth\SendOTPRequest;
use App\Http\Requests\Api\Auth\VerifyOTPRequest;
use App\Http\Requests\Api\V1\Client\BrokerCreateAccountRequest;
use App\Http\Requests\Api\V1\Client\CompanyCreateAccountRequest;
use App\Http\Requests\Api\V1\Client\EditProfile;
use App\Http\Requests\Api\V1\Client\OwnerCreateAccountRequest;
use App\Http\Resources\Api\Auth\ClientResource;
use App\Http\Resources\Api\V1\Client\BrokerResource;
use App\Http\Resources\Api\V1\Client\CompanyResource;
use App\Http\Resources\Api\V1\Client\OwnerResource;
use App\Http\Resources\Api\V1\Client\UserClientResource;
use App\Services\Auth\AuthClientService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group App Client
 * Manage Client App Apis
 *
 * @subGroup Auth
 * @subgroupDescription Auth Cycle Apis
 */
class AuthController extends Controller
{
    use ApiResponseTrait;

    private $authClientService;

    private string $modelResource = ClientResource::class;
    private array $relations = [];

    public function __construct(AuthClientService $authClientService)
    {
        $this->authClientService = $authClientService;
    }

    /**
     * Client Login.
     *
     * an API which Offers a mean to login a client
     * @unauthenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function login(LoginClientRequest $request): JsonResponse
    {
        $user = $this->authClientService->login($request);

        if (!in_array($user->type, UserTypeEnum::appTypes(), true)) {
            return $this->errorUnauthorized(__('Unauthorized'));
        }

        if ($errorResponse = $this->validateAppAccountAccess($user)) {
            return $errorResponse;
        }

        return $this->respondWithModelData(
            new UserClientResource(
                $user->load(['roles', 'city', 'location', 'company'])
            )
        );
    }

    /**
     * Client Login by Email.
     *
     * Authenticate a user using email and password and return the client profile with token.
     *
     * @unauthenticated
     */
    public function emailLogin(LoginRequest $request): JsonResponse
    {
        $user = $this->authClientService->login($request);

        if ($user->type === UserTypeEnum::COMPANY_EMPLOYEE) {
            $user->loadMissing('employee');

            if (
                $user->status === UserStatusEnum::SUSPENDED
                || ($user->employee && $user->employee->status === UserStatusEnum::SUSPENDED)
            ) {
                $user->tokens()->where('token', hash('sha256', explode('|', (string) $user->access_token, 2)[1] ?? ''))->delete();

                return $this->respondWithErrors(__('Account is suspended'), 403, [
                    'account' => [__('Account is suspended')],
                ]);
            }

            $this->authClientService->activateEmployeeIfPending($user);
        }

        return $this->respondWithModelData(
            new UserClientResource(
                $user->load(['roles', 'city', 'location', 'company', 'employee'])
            ),
            message: __('Logged in Successfully')
        );
    }

    public function clientLogin(LoginClientRequest $request): JsonResponse
    {
        $user = $this->authClientService->login($request);

        if ($user->type != UserTypeEnum::INDIVIDUAL) {
            return $this->errorUnauthorized(__('Unauthorized'));
        }

        if ($errorResponse = $this->validateAppAccountAccess($user)) {
            return $errorResponse;
        }

        return $this->respondWithModelData(
            new UserClientResource(
                $user->load(['roles', 'city'])
            )
        );
    }

    public function brokerLogin(LoginClientRequest $request): JsonResponse
    {
        $broker = $this->authClientService->login($request);

        if ($broker->type !== UserTypeEnum::BROKER) {
            return $this->errorUnauthorized(__('Unauthorized'));
        }

        if ($errorResponse = $this->validateAppAccountAccess($broker)) {
            return $errorResponse;
        }

        return $this->respondWithModelData(
            new UserClientResource(
                $broker->load(['roles', 'city', 'location'])
            )
        );
    }

    public function companyLogin(LoginClientRequest $request): JsonResponse
    {
        $user = $this->authClientService->login($request);

        if (!in_array($user->type, UserTypeEnum::companyTypes(), true)) {
            return $this->errorUnauthorized(__('Unauthorized'));
        }

        if ($errorResponse = $this->validateAppAccountAccess($user)) {
            return $errorResponse;
        }

        return $this->respondWithModelData(
            new UserClientResource(
                $user->load(['roles', 'city', 'location', 'company.city', 'company.location'])
            )
        );
    }

    public function individualUpdateProfile(EditProfile $request): JsonResponse
    {
        $client = $this->authClientService->updateProfile($request);

        if ($request->has("image")) {
            uploadImage('client-image', $request->file('image'), $client);
        }

        return $this->respondWithModelData(
            new UserClientResource(
                $client
            )
        );

    }

    /**
     * Client Register.
     *
     * an API which Offers a mean to register a new client
     * @unauthenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->authClientService->registerByEmail($request);

        return $this->respondWithModelData(
            new UserClientResource($user),
            message: __('Registered Successfully')
        );
    }

    public function registerClient(RegisterClientRequest $request): JsonResponse
    {
        $client = $this->authClientService->register($request);

        return $this->respondWithModelData(
            new UserClientResource(
                $client
            )
        );
    }

    public function brokerCreateAccount(BrokerCreateAccountRequest $request): JsonResponse
    {
        $broker = $this->authClientService->brokerCreateAccount($request);

        return $this->respondWithModelData(
            new BrokerResource($broker)
        );
    }

    public function companyCreateAccount(CompanyCreateAccountRequest $request): JsonResponse
    {
        $company = $this->authClientService->companyCreateAccount($request);

        return $this->respondWithModelData(
            new CompanyResource($company)
        );
    }

    public function ownerCreateAccount(OwnerCreateAccountRequest $request): JsonResponse
    {
        $owner = $this->authClientService->ownerCreateAccount($request);

        return $this->respondWithModelData(
            new OwnerResource($owner)
        );
    }

    public function brokerRegister(BrokerRegisterRequest $request): JsonResponse
    {
        $broker = $this->authClientService->brokerRegister($request);

        return $this->respondWithModelData(
            new UserClientResource(
                $broker
            )
        );
    }

    public function companyRegister(CompanyRegisterRequest $request): JsonResponse
    {
        $companyOwner = $this->authClientService->companyRegister($request);

        return $this->respondWithModelData(
            new UserClientResource(
                $companyOwner
            )
        );
    }

    public function activateCompanyEmployee(ActivateCompanyEmployeeRequest $request): JsonResponse
    {
        $employee = $this->authClientService->activateCompanyEmployee($request);

        return $this->respondWithModelData(
            new UserClientResource(
                $employee
            )
        );
    }

    /**
     * Send OTP To Mobile Number.
     *
     * an API which Offers a mean to Send OTP To Mobile Number.
     * @unauthenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function sendOTP(SendOTPRequest $request): JsonResponse
    {
        return $this->respondWithArray(
            config('global.return_otp_in_response') ? [
                "verification_code" =>
                $this->authClientService->sendOTP($request)->OTP
            ] : []
        );
    }

    /**
     * Re-Send OTP.
     *
     * an API which Offers a mean to Re-Send OTP.
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    
    public function resendOTP(Request $request): JsonResponse
    {
        $returned = $this->authClientService->resendOTP($request);
        if (!$returned){
            return $this->setStatusCode(401)->respondWithError(__('Unauthorized'));
        }
        return $this->respondWithArray(
            ['data' => [
                "verification_code" => $returned->OTP,
            ]]
        );
    }

    /**
     * OTP Verification.
     *
     * an API which Offers a mean to verify user otp
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function verifyOTP(VerifyOTPRequest $request): JsonResponse
    {
        return $this->authClientService->verifyOTP($request);
    }

    public function mobileVerifyOTP(VerifyOTPRequest $request): JsonResponse
    {
        return $this->authClientService->mobileVerifyOTP($request);
    }
    /**
     * Client New Password.
     *
     * an API which Offers a mean to set new password for logged out clients after verification step.
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function resetpassword(ResetPasswordRequest $request): JsonResponse
    {
        return $this->authClientService->resetPassword($request);
    }

    /**
     * Reset Password with Reset Token.
     *
     * Reset a user's password using the single-use `reset_token` issued by `verify-otp` for password reset.
     *
     * @unauthenticated
     */
    public function resetPasswordWithOtp(ResetPasswordWithOtpRequest $request): JsonResponse
    {
        $this->authClientService->resetPasswordWithOtp($request);

        return $this->respondWithSuccess(__('Password Reset Successfully'));
    }

    /**
     * Client Change Password.
     *
     * an API which Offers a mean to Change password for logged in client.
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        return $this->authClientService->changePassword($request);
    }

    /**
     * Client Forget Password.
     *
     * an API which Offers a mean to reset client password for logged out clients.
     * @unauthenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function forgetPassword(ForgetPasswordRequest $request): JsonResponse
    {
        return $this->respondWithModelData(
            new ClientResource(
                $this->authClientService->forgetPassword($request)
            )
        );
    }

    /**
     * Forget Password by Email.
     *
     * Send a password reset OTP to the user's registered email address.
     *
     * @unauthenticated
     */
    public function forgetPasswordByEmail(ForgetPasswordEmailRequest $request): JsonResponse
    {
        $this->authClientService->forgetPasswordByEmail($request);

        return $this->respondWithSuccess(__('If the email exists, a verification code has been sent'));
    }


    /**
     * Client Change Mobile.
     *
     * an API which Offers a mean to change client mobile number.
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function changeMobile(ChangeMobileRequest $request): JsonResponse
    {
        return $this->respondWithModelData(
            new ClientResource(
                $this->authClientService->changeMobile($request)
            )
        );
    }


    /**
     * Client Profile.
     *
     * an API which Offers a mean to login a client
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function profile(Request $request): JsonResponse
    {
        return $this->respondWithModelData(
            new ClientResource(
                $this->authClientService->profile($request)
            )
        );
    }

    /**
     * Client logout.
     *
     * an API which Offers a mean to logout a client
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function logout(Request $request)
    {
        $this->authClientService->logout($request);
        return $this->respondWithSuccess(
            __('Logged out Successfully')
        );
    }

    /**
     * Client Delete Account.
     *
     * an API which Offers a mean to delete a client account
     * @authenticated
     * @header Api-Key xx
     * @header Api-Version v1
     * @header Accept-Language ar
     */
    public function deleteAccount(Request $request): JsonResponse
    {
        return $this->authClientService->deleteAccount($request);
    }

    private function validateAppAccountAccess($user): ?JsonResponse
    {
        if ($user->status === UserStatusEnum::SUSPENDED || !$user->isActive()) {
            return $this->respondWithErrors(__('Account is suspended'), 403, [
                'account' => [__('Account is suspended')],
            ]);
        }

        if ($user->type === UserTypeEnum::BROKER && $user->approval_status !== ProviderApprovalStatusEnum::ACCEPTED) {
            return $this->respondWithErrors(__('Broker Not approved Yet'), 416, [
                'code' => [__('Broker Not approved Yet')],
            ]);
        }

        if (in_array($user->type, UserTypeEnum::companyTypes(), true)) {
            if ($user->type === UserTypeEnum::COMPANY_EMPLOYEE && $user->status === UserStatusEnum::PENDING) {
                return $this->respondWithErrors(__('Employee account not activated yet'), 416, [
                    'code' => [__('Employee account not activated yet')],
                ]);
            }

            $user->loadMissing('company');
            if (!$user->company || $user->company->approval_status !== ProviderApprovalStatusEnum::ACCEPTED) {
                return $this->respondWithErrors(__('Company Not approved Yet'), 416, [
                    'code' => [__('Company Not approved Yet')],
                ]);
            }

            if (!$user->company->is_active) {
                return $this->respondWithErrors(__('Company is suspended'), 403, [
                    'company' => [__('Company is suspended')],
                ]);
            }
        }

        return null;
    }
}
