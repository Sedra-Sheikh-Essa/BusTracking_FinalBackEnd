<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User ;
use  Illuminate\Support\Facades\Auth ;
use Illuminate\Support\Str ;

class UserController extends Controller
{

    public function allUser()
    {
        $users = User::where('role','user')->get() ;
        return response()->json($users) ;

    }

      // حظر المستخدم
      public function block(Request $request)
      {
          
          $user = User::findOrFail($request->id);
  
          $user->blocked  = true;
          $user->save();
  
          return response()->json([
              'message' => 'User has been banned successfully.',
              'user'    => [
                  'id'         => $user->id,
                  'name'=>$user->name ,
                  'email' => $user->email ,
                  'isbanned'  => $user->blocked,
             
              ],
          ], 200);
      }


       // رفع الحظر عن المستخدم
    public function unblock(Request $request)
    {
      
        $user = User::findOrFail($request->id);

     
        if (!$user->blocked) {
            return response()->json([
                'message' => 'User is not banned.',
            ], 400);
        }

        // إلغاء الحظر
        $user->blocked   = false;
        $user->save();

        return response()->json([
            'message' => 'User has been unbanned successfully.',
            'user'    => [
                'id'         => $user->id,
                'name'=>$user->name ,
                'email' => $user->email ,
                'isbanned'  => $user->blocked,
            ],
        ], 200);
    }

  
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json([
                'message' => 'You must login first'
            ], 401);
        }

        // جلب بيانات المستخدم الحالي مباشرة ككائن (Object) وليس كمصفوفة بداخلها كائن
        $user_data = User::where('id', $user->id)->first();

        return response()->json([
            'status' => true,
            'data'   => $user_data
        ], 200);
    }

    

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json([
                'message' => 'You must login first'
            ], 401);
        }

        // أضفنا التحقق من حقل area المتواجد في الفرونت إند
        $request->validate([
            'name'     => 'nullable|string|min:3|max:255',
            'email'    => 'nullable|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:6|max:255',
            'age'      => 'nullable|integer|min:1|max:120',
            'gender'   => 'nullable|in:male,female',
            'phone'    => 'nullable|string|regex:/^([0-9\s\-\+\(\)]*)$/|min:8|max:20',
        ]);

        if($request->has('name')){
            $user->name = $request->name;
        }

        if($request->has('email')){
            $user->email = $request->email;
        }

        if($request->has('password')){
            $user->password = bcrypt($request->password);
        }

        if($request->has('age')){
            $user->age = $request->age;
        }

        if($request->has('gender')){
            $user->gender = $request->gender;
        }

        if($request->has('phone')){
            $user->phone = $request->phone;
        }


        $user->save();

        // نرسل البيانات الجديدة بعد الحفظ مباشرة لتقرأها الواجهة تلقائياً
        return response()->json([
            'status'  => true,
            'message' => 'Complete Update Your Profile successfully,',
            'data'    => $user
        ], 200);
    }

}
