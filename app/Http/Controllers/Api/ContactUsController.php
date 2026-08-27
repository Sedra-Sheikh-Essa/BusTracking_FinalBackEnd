<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ContactUs;
use Illuminate\Support\Facades\Validator;

class ContactUsController extends Controller
{
    //

        public function store(Request $request)
        {
            // التحقق من البيانات
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'required|email',
                'phone' => 'required|string|max:20',
                'message' => 'required|string',
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'errors' => $validator->errors()
                ], 422);
            }
    
            // حفظ الرسالة
            $contact = ContactUs ::create($request->all());
    
            return response()->json([
                'status' => 'success',
                'message' => 'تم إرسال رسالتك بنجاح!',
                
            ]);
        }
    
}
