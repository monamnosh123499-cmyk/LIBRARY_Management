<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRegesterInformation;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\PasswordResetCode;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\StoreLoginInfo;

use App\Http\Requests\ResetPasswordRequest;

use App\Http\Requests\VerifyAccountRequest;
class AuthController extends Controller
{
    public function register(StoreUserRegesterInformation $request)
    {
        $user = User::create($request->validated());

        $code = (string) random_int(1000, 9999);

        PasswordResetCode::updateOrCreate(
            ['phone' => $user->phone, 'type' => 'verify'],
            [
                'code'       => Hash::make($code),
                'expires_at' => now()->addMinutes(10),
            ]
        );

        Log::info("Verify code for {$user->phone}: {$code}");

        return response()->json([
            'message' => 'تم التسجيل، أدخلي الكود المرسل لرقمك',
            'phone'   => $user->phone,
        ], 201);
    }

//---------------------------------------------------------------

    public function login(StoreLoginInfo $request)
    {
        $validated = $request->validated();

        $user = User::where('phone', $validated['phone'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'بيانات الدخول غير صحيحة',
            ], 401);
        }

        // الجديد
        if ($user->phone_verified_at === null) {
            return response()->json([
                'message' => 'حسابك غير مفعّل، أدخلي كود التحقق',
            ], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'تم تسجيل الدخول',
            'user'    => $user,
            'token'   => $token,
        ]);
    //--------------------------------------------------------------
    }
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'تم تسجيل الخروج',
        ]);
    }






    public function forgotPassword(Request $request)
    {
        $validated = $request->validate([
            'phone' => ['required', 'string'],
        ]);

        $user = User::where('phone', $validated['phone'])->first();

        if ($user) {
            $code = (string) random_int(1000, 9999);

            PasswordResetCode::updateOrCreate(
                ['phone' => $validated['phone'], 'type' => 'reset'],
                [
                    'code'       => Hash::make($code),
                    'expires_at' => now()->addMinutes(10),
                ]
            );

            Log::info("Reset code for {$validated['phone']}: {$code}");
        }

        return response()->json([
            'message' => 'إذا الرقم مسجّل، رح يوصلك كود',
        ]);
    }




    public function verifyAccount(VerifyAccountRequest $request)
    {
        $validated = $request->validated();

        $record = PasswordResetCode::where('phone', $validated['phone'])
            ->where('type', 'verify')
            ->first();

        $invalid = ! $record
            || $record->expires_at->isPast()
            || ! Hash::check($validated['code'], $record->code);

        if ($invalid) {
            return response()->json(['message' => 'الكود غير صحيح أو منتهي'], 422);
        }

        $user = User::where('phone', $validated['phone'])->firstOrFail();

        $user->phone_verified_at = now();
        $user->save();

        $record->delete();

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'تم تفعيل الحساب',
            'user'    => $user,
            'token'   => $token,
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request)
    {
        $validated = $request->validated();

        $record = PasswordResetCode::where('phone', $validated['phone'])
            ->where('type', 'reset')
            ->first();

        $invalid = ! $record
            || $record->expires_at->isPast()
            || ! Hash::check($validated['code'], $record->code);

        if ($invalid) {
            return response()->json(['message' => 'الكود غير صحيح أو منتهي'], 422);
        }

        $user = User::where('phone', $validated['phone'])->firstOrFail();

        $user->password = $validated['password'];
        $user->save();

        $record->delete();
        $user->tokens()->delete();
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'تم تغيير كلمة المرور',
            'user'    => $user,
            'token'   => $token,
        ]);
    }




}
