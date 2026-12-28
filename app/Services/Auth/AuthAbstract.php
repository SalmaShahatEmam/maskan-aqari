<?php

namespace App\Services\Auth;

use App\Enum\UserTypeEnum;
use App\Http\Requests\Api\Auth\ChangeMobileRequest;
use App\Http\Requests\Api\Auth\ChangePasswordRequest;
use App\Http\Requests\Api\Auth\ResetPasswordRequest;
use App\Http\Requests\Api\Auth\SendOTPRequest;
use App\Http\Requests\Api\Auth\VerifyOTPRequest;
use App\Http\Resources\Api\Auth\AdminResource;
use App\Mail\OTPMail;
use App\Models\AuthenticatableOtp;
use App\Models\User;
use App\Traits\ApiResponseTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use phpDocumentor\Reflection\Types\True_;

abstract class AuthAbstract
{
    use ApiResponseTrait;

    public const PASSWORD_RESET_TOKEN_EXPIRATION_MINUTES = 15;

    protected bool $loginRequireSendOTP;

    public $model;

    public function __construct(User $model)
    {
        $this->loginRequireSendOTP = config('global.login_require_otp');
        $this->model = $model;
    }

    /**
     * Login
     */
    public function login(FormRequest $request, $abilities = null)
    {
        $request->authenticate();
        $user = $request->user();
        // TODO handel Cloud messaging
        $accessToken = $user->createToken('snctumToken', $abilities ?? [], now()->addMonths(3))->plainTextToken;

        if ($this->loginRequireSendOTP) {
            tap($user)->update([
                'email_verified_at' => null,
            ])->fresh();
            $user->access_token = $accessToken;

            return $this->handelOTPMethod($user);
        }
        $user->access_token = $accessToken;

        return $user;
    }

    public function sendOTP(SendOTPRequest $request)
    {
        $user = $this->model::query()->whereMobile($request->mobile)->first();
        $user->access_token = $request->bearerToken();

        return $this->handelOTPMethod($user);
    }

    public function updateProfile($request)
    {
        $user = $request->user();
        $user->update($request->only(['email', 'city_id']));

        return $user;
    }

    public function resendOTP(Request $request)
    {
        $user = $request->user();
        $user->access_token = $request->bearerToken();

        return $this->handelOTPMethod($user);
    }

    /**
     * verify OTP.
     */
    public function mobileVerifyOTP(VerifyOTPRequest $request): JsonResponse
    {
        $user = $request->user()->loadMissing('latestOTPToken');
        if (is_null($user->latestOTPToken)) {
            return $this->respondWithSuccess(__('Failed Operation'));
        }

        if ($request->code != $user->latestOTPToken->code) {
            return $this->setStatusCode(422)->respondWithError(__('Code Not Matched'),
                errors: ['code' => [__('Code Not Matched')]]);
        }

        if ($user->latestOTPToken?->isValid()) {
            $user->latestOTPToken->update([
                'active' => false,
            ]);
            tap($user)->update([
                'mobile' => $user->mobile_change,
                'mobile_change' => null,
            ])->fresh();

            return $this->respondWithSuccess(__('otp-sucess'));
        }

        return $this->setStatusCode(422)->respondWithError(__('Code Expired'),
            errors: ['code' => [__('Code Expired')]]);
    }

    public function verifyOTP(VerifyOTPRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();
        if (is_null($user)) {
            return $this->setStatusCode(422)->respondWithError(
                __('Failed Operation'),
                errors: ['code' => [__('Failed Operation')]]
            );
        }

        $purpose = $request->input('purpose') ?: AuthenticatableOtp::PURPOSE_EMAIL_VERIFICATION;

        $otp = $user->OTPTokens()
            ->where('purpose', $purpose)
            ->latest('id')
            ->first();

        if (is_null($otp)) {
            return $this->setStatusCode(422)->respondWithError(
                __('Failed Operation'),
                errors: ['code' => [__('Failed Operation')]]
            );
        }

        if ($request->code != $otp->code) {
            return $this->setStatusCode(422)->respondWithError(
                __('Code Not Matched'),
                errors: ['code' => [__('Code Not Matched')]]
            );
        }

        if (! $otp->isValid()) {
            return $this->setStatusCode(422)->respondWithError(
                __('Code Expired'),
                errors: ['code' => [__('Code Expired')]]
            );
        }

        if ($otp->purpose === AuthenticatableOtp::PURPOSE_PASSWORD_RESET) {
            $resetToken = DB::transaction(function () use ($user, $otp): string {
                $otp->update([
                    'active' => false,
                ]);

                $token = Str::random(64);

                DB::table('password_reset_tokens')->updateOrInsert(
                    ['email' => strtolower($user->email)],
                    [
                        'token' => Hash::make($token),
                        'created_at' => now(),
                    ]
                );

                return $token;
            });

            return $this->respondWithSuccess(
                __('OTP Verified Successfully'),
                [
                    'reset_token' => $resetToken,
                    'expires_in_minutes' => self::PASSWORD_RESET_TOKEN_EXPIRATION_MINUTES,
                ]
            );
        }

        DB::transaction(function () use ($otp, $user): void {
            $otp->update([
                'active' => false,
            ]);
            $user->update([
                'email_verified_at' => now(),
            ]);
        });
        $user->access_token = is_null($user->currentAccessToken())
            ? $user->createToken('snctumToken', $abilities ?? [], now()->addHours(1))->plainTextToken
            : $request->bearerToken();

        // TODO : send request to admin to approve and notification to admin

        return $this->respondWithSuccess(
            __('OTP Verified Successfully'),
            ['user' => new AdminResource($user)]
        );
    }

    /**
     * forget password.
     *
     * @return JsonResponse
     */
    public function forgetPassword(FormRequest $request, $abilities = null)
    {
        $user = $this->model::whereMobile($request->mobile)->first();
        tap($user)->update([
            'email_verified_at' => null,
        ])->fresh();
        $user->access_token = is_null($user->currentAccessToken()) ? $user->createToken('snctumToken', $abilities ?? [], now()->addHours(1))->plainTextToken : $user->currentAccessToken();

        return $this->handelOTPMethod($user);
    }

    /**
     * change password
     */
    public function changePassword(ChangePasswordRequest $request, $abilities = null): JsonResponse
    {
        $user = $request->user();
        if (Hash::check($request->old_password, $user->password)) {

            $user->password = $request->password;
            $user->save();

            $user->currentAccessToken()->delete();

            $user->access_token = $user->createToken('snctumToken', $abilities ?? [], now()->addMonths(3))->plainTextToken;

            return $this->respondWithArray(['access_token' => $user->access_token, 'message' => __('Password Changed Successfully')]);
        } else {
            return $this->setStatusCode(422)->respondWithError(__('Current Password Wrong'));
        }
    }

    /**
     * reset password.
     */
    public function resetPassword(ResetPasswordRequest $request, $abilities = null): JsonResponse
    {
        $user = $request->user();
        $user->password = $request->password;
        $user->save();
        $user->currentAccessToken()->delete();
        $user->access_token = $user->createToken('snctumToken', $abilities ?? [], now()->addMonths(3))->plainTextToken;

        return $this->respondWithArray(['access_token' => $user->access_token, 'message' => __('Password Reset Successfully')]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
    }

    /**
     * change user mobile.
     *
     * @return User
     */
    public function changeMobile(ChangeMobileRequest $request)
    {
        $user = $request->user();
        tap($user)->update([
            'mobile_change' => $request->mobile,
        ])->fresh();
        $user->access_token = $request->bearerToken();

        return $this->handelOTPMethod($user);
    }

    public function profile(Request $request)
    {
        return $request->user();
    }

    protected function handelMobileOTP($user)
    {
        $user->loadMissing('latestOTPToken');
        $fixedOTPNumbers = json_decode(Storage::disk('local')->get('fixed_otp_numbers.json'), true);
        $fixedOTP = false;

        if (in_array($user->mobile, $fixedOTPNumbers)) {
            $fixedOTP = true;
        }
        $user->OTP = $fixedOTP ? '1234' : randomCode(4, 1);
        $message = __('otp_message', ['code' => $user->OTP]);
        $flag = sendSMS($message, $user->mobile);
        $user->sms = $flag;
        $user->OTPTokens()->save(new AuthenticatableOtp([
            'code' => $user->OTP,
        ]));

        return $user;
    }

    protected function handelMailOTP($user, string $purpose = AuthenticatableOtp::PURPOSE_EMAIL_VERIFICATION)
    {
        $latestOtp = $user->OTPTokens()
            ->where('purpose', $purpose)
            ->latest('id')
            ->first();

        $sendMail = false;
        $createRecord = false;

        if (is_null($latestOtp) || ! $latestOtp->isValid()) {
            $user->OTP = '123456'; // randomCode(6, 1);
            $sendMail = false;
            $createRecord = true;
        } else {
            $user->OTP = $latestOtp->code;
            $sendMail = false;
        }

        if ($sendMail) {
            $user->mailed = Mail::to($user->email)
                ->sendNow(new OTPMail($user->OTP));
        }

        if ($createRecord && (! $sendMail || $user->mailed)) {
            $user->OTPTokens()
                ->where('purpose', $purpose)
                ->update(['active' => false]);

            $user->OTPTokens()->save(new AuthenticatableOtp([
                'code' => $user->OTP,
                'purpose' => $purpose,
            ]));
        }

        return $user;
    }

    protected function handelOTPMethod($user)
    {

  

        return $user->type == UserTypeEnum::ADMIN ? $this->handelMailOTP($user) : $this->handelMailOTP($user);
    }

    public function deleteAccount(Request $request)
    {
        $user = $request->user();
        $user->tokens()->delete();
        $user->delete();
        $this->respondWithSuccess(__('Deleted Successfully'));
    }

    abstract public function register(FormRequest $request, $abilities = null);
}
