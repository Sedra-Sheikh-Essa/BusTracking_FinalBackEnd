<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str ;
use Illuminate\Support\Facades\Validator;
use App\Http\Trait\GeneralTrait;
use Illuminate\Support\Facades\Hash;
use App\Models\User ;
use App\Http\Resources\UserResource ;
use App\Models\Otp;
use Illuminate\Support\Facades\Mail;
use App\Mail\OtpMail;


class AuthController extends Controller
{
    use GeneralTrait ;

 // 🔹 SEND OTP
 public function sendOtp(Request $request)
 {
     $request->validate([
         'email' => 'required|email|exists:users,email',
     ]);

     // 🔥 توليد OTP
     $otp = rand(100000, 999999);

     Otp::updateOrCreate(
         ['email' => $request->email],
         [
             'otp' => $otp,
             'expires_at' => now()->addMinutes(5)
         ]
     );

     Mail::to($request->email)->send(new OtpMail($otp));

     return response()->json([
         'message' => 'OTP sent successfully'
     ]);
 }

 // 🔹 VERIFY OTP
 public function verifyOtp(Request $request)
{
    $request->validate([
        'email' => 'required|email|exists:users,email',
        'otp' => 'required'
    ]);

    $otpRecord = Otp::where('email', $request->email)
        ->where('otp', $request->otp)
        ->where('expires_at', '>', now())
        ->first();

    if (!$otpRecord) {
        return response()->json([
            'message' => 'Invalid OTP'
        ], 422);
    }

    // حذف OTP
    $otpRecord->delete();

    // 🔥 جلب المستخدم
    $user = User::where('email', $request->email)->first();

    // 🔥 تفعيل الحساب
    $user->update([
        'email_verified_at' => now()
    ]);

    $user->tokens()->delete();

    // 🔥 إنشاء توكن (هذا هو تسجيل الدخول)
    $token = $user->createToken('auth-token')->plainTextToken;

    return response()->json([
        'message' => 'OTP verified successfully',
        'user' => new UserResource($user),
        'token' => $token
    ]);
}

 // 🔥 RESEND OTP
public function resendOtp(Request $request)
{
    $request->validate([
        'email' => 'required|email|exists:users,email'
    ]);

    $otp = rand(100000, 999999);

    // تصحيح: المصفوفة الأولى لشروط البحث، الثانية للقيم المحدثة
    Otp::updateOrCreate(
        ['email' => $request->email],
        [
            'otp'        => $otp,
            'expires_at' => now()->addMinutes(5)
        ]
    );

    Mail::to($request->email)->send(new OtpMail($otp));

    return response()->json([
        'message' => 'OTP resent successfully'
    ]);
}


public function register(Request $request)
{
    $validator = Validator::make($request->all(), [
        'name'     => 'required|string|min:3|max:255',
        'email'    => 'required|email:rfc,dns',
        'password' => 'required|string|min:6|max:255',
        'age'      => 'required|integer|min:1|max:120',
        'gender'   => 'required|in:male,female',
        'phone'    => 'required|string|regex:/^([0-9\s\-\+\(\)]*)$/|min:8|max:20',
        // ملاحظة: أزلنا unique:users,email و unique:users,phone من الفاليديشن
        // سنتعامل مع التفرد يدوياً
    ]);

    if ($validator->fails()) {
        return response()->json(['message' => $validator->errors()->first()], 422);
    }

    // 1. هل الإيميل موجود مسبقاً؟
    $existingUser = User::where('email', $request->email)->first();

    if ($existingUser) {
        // موجود مسبقاً: تحقق من حالة التفعيل
        if (!is_null($existingUser->email_verified_at)) {
            // مفعل بالفعل → خطأ (لا يمكن التسجيل مرة أخرى)
            return $this->apiResponse(null, false, 'Email already verified. Please login.', 409);
        }

        // غير مفعل: تحديث بياناته (الاسم، كلمة المرور، العمر، الجنس، الهاتف)
        // ولكن يجب التأكد أن الهاتف ليس مستخدماً من قبل مستخدم آخر
        $phoneExists = User::where('phone', $request->phone)
            ->where('id', '!=', $existingUser->id)
            ->exists();
        if ($phoneExists) {
            return $this->apiResponse(null, false, 'Phone number already in use.', 422);
        }

        $existingUser->update([
            'name'     => $request->name,
            'password' => bcrypt($request->password),
            'age'      => $request->age,
            'gender'   => $request->gender,
            'phone'    => $request->phone,
            // email_verified_at يبقى null
        ]);

        // إرسال OTP جديد
        $otp = rand(100000, 999999);
        Otp::updateOrCreate(
            ['email' => $existingUser->email],
            ['otp' => $otp, 'expires_at' => now()->addMinutes(5)]
        );
        Mail::to($existingUser->email)->send(new OtpMail($otp));

        return response()->json([
            'message' => 'OTP sent to existing account. Please verify.'
        ]);
    }

    // 2. إيميل غير موجود: تحقق من الهاتف إذا كان مستخدماً من قبل أحد
    if (User::where('phone', $request->phone)->exists()) {
        return $this->apiResponse(null, false, 'Phone number already in use.', 422);
    }

    // 3. إنشاء مستخدم جديد
    $user = User::create([
        'uuid'              => Str::uuid(),
        'name'              => $request->name,
        'email'             => $request->email,
        'password'          => bcrypt($request->password),
        'age'               => $request->age,
        'gender'            => $request->gender,
        'phone'             => $request->phone,
        'email_verified_at' => null,
    ]);

    // إرسال OTP
    $otp = rand(100000, 999999);
    Otp::updateOrCreate(
        ['email' => $user->email],
        ['otp' => $otp, 'expires_at' => now()->addMinutes(5)]
    );
    Mail::to($user->email)->send(new OtpMail($otp));

    return response()->json([
        'message' => 'Registered successfully, please verify OTP'
    ]);
}


    public function login(Request $request)
    {
        // Validate
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->apiResponse(null, false, $validator->errors()->first(), 422);
        }

        try {

            // 🔍 البحث عن المستخدم
            $user = User::where('email', $request->email)->first();

            if (!$user) {
                return $this->apiResponse(null, false, 'User not found.', 404);
            }

            // 🔥 لازم يكون مفعل
            if (is_null($user->email_verified_at)) {
                return $this->apiResponse(null, false, 'Please verify your email first.', 403);
            }

            // 🔐 تحقق من الباسورد
            if (!Hash::check($request->password, $user->password)) {
                return $this->apiResponse(null, false, 'Invalid email or password.', 400);
            }

            // 🔥 حذف التوكنات القديمة (session واحد)
            $user->tokens()->delete();

            // 🔥 إنشاء توكن
            $data['user'] = new UserResource($user);
            $data['token'] = $user->createToken('MyApp')->plainTextToken;

            return $this->apiResponse($data, true, 'Login successful', 200);

        } catch (\Exception $ex) {
            return $this->apiResponse(null, false, $ex->getMessage(), 500);
        }
    }

public function logout(Request $request)
{
    $request->user()->currentAccessToken()->delete();

    return response()->json([
        'message' => 'Logged out'
    ]);
}


}
