<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Complaint ;
use App\Models\Bus ;
use Illuminate\Support\Facades\Mail;
use App\Models\User ;


class ComplaintController extends Controller
{

    public function index()
    {
        $complaints = Complaint::all() ;

        return response()->json($complaints);
    }

    public function update(Request $request)
    {
        $complaint  = Complaint::findOrFail($request->id) ;
        $validated = $request->validate([
            'response' => 'required|string',
        
        ]);

        $complaint->status = 'inprogress' ;
        $complaint->save() ;

        $user = User::where('id',$complaint->user_id)->first() ;
        $email = $user->email  ; 

        $tracking_code = $complaint->tracking_code ;

      
          // إرسال الإيميل
   
          Mail::raw(
       "تم استلام الشكوى رقم  {$tracking_code} ,
        {$request->response}
        " ,
        function ($message) use ($user) {
            $message->to($user->email)
                    ->subject(' Complaint Response');
        }
    );

    return response()->json([
        'message' => 'Complaint complete . Please check your email for more Details'
    ], 201);
    

    }



    public function cancel(Request $request)
    {
        $complaint  = Complaint::findOrFail($request->id) ;
      

        $complaint->status = 'rejected' ;
        $complaint->save() ;

        $user = User::where('id',$complaint->user_id)->first() ;
        $email = $user->email  ; 

        $tracking_code = $complaint->tracking_code ;
        
          // إرسال الإيميل
    Mail::raw(
        "تم الغاء الشكوى رقم  {$tracking_code} لانها لاتستوفي شروط المعالجة .
        اذا كان لديك أي تفاصيل اضافية ,يمكنك اعادة تقديم الشكوى من جديد .
        مع التحية فريق الدعم ",
        function ($message) use ($user) {
            $message->to($user->email)
                    ->subject(' Rejected Complaint');
        }
    );

    return response()->json([
        'message' => 'Complaint has been rejected . '
    ], 201);

    
    }


    public function resolve(Request $request)
    {
        $complaint  = Complaint::findOrFail($request->id) ;
      

        $complaint->status = 'resolved' ;
        $complaint->save() ;

        $user = User::where('id',$complaint->user_id)->first() ;
        $email = $user->email  ; 

        $tracking_code = $complaint->tracking_code ;
      
        
          // إرسال الإيميل
    Mail::raw(
        "نود اعلامك تم معالجة شكوالك رقم  {$tracking_code} بنجاح .
        اذا استمرت المشكلة أو ظهرت تفاصيل جديدة يمكنك فتح شكوى جديدة  .
        نشكرك على مساهمتك في تحسين خدمة النقل .
        مع التحية فريق الدعم .",
        function ($message) use ($user) {
            $message->to($user->email)
                    ->subject('قesolved Complaint');
        }
    );

    return response()->json([
        'message' => 'Complaint has been resolved . '
    ], 201);

    
    }



    //
    public function track(Request $request)
{
    $complaint = Complaint::where('tracking_code', $request->tracking_code)->first();

    if (!$complaint) {
        return response()->json([
            'message' => 'Complaint not found'
        ], 404);
    }

    return response()->json([
        
        'status' => $complaint->status,

    ]);

}



public function store(Request $request)
{
    $user = auth()->user();

    if (!$user) {
        return response()->json([
            'message' => 'You must login first'
        ], 401);
    }

    $validated = $request->validate([
        'busNumber' => 'required|exists:buses,busNumber',
        'type' => 'required|string',
        'description' => 'string|nullable',
        'incidentDate' => 'required|date',
        'images.*' => 'nullable|file|mimes:jpg,jpeg,png,mp4,mov,avi|max:20480', // صور + فيديو
    ]);

    // تحويل نوع الشكوى
    $typeMap = [
        'تأخير' => 'delay',
        'نظافة' => 'cleanliness',
        'امان' => 'safety',
        'أمان' => 'safety',
        'السائق' => 'driver',
        'سائق' => 'driver',
    ];

    $type = $typeMap[$validated['type']] ?? 'others';

    // جلب الباص
    $bus = Bus::where('busNumber', $validated['busNumber'])->firstOrFail();

    // توليد tracking code
    do {
        $tracking_code = strtoupper(Str::random(6));
    } while (Complaint::where('tracking_code', $tracking_code)->exists());

    // رفع الصور/الفيديو
  
    $imagesPaths = [];

    if ($request->hasFile('images')) {
    
        $file = $request->file('images');
    
        $imageName = time() . '_' . $file->getClientOriginalName();
    
        $path = $file->storeAs('images', $imageName, 'public');
    
        $imagesPaths[] = $path;
    }

    if($request->description)
    {
        $description= $request->description ;
    }else{$description =null  ;}


    // إنشاء الشكوى
    $complaint = Complaint::create([
        'uuid' => Str::uuid(),
        'tracking_code' => $tracking_code,
        'bus_id' => $bus->id,
        'user_id' => $user->id,
        'type' => $type,
        'description' => $description,
        'status' => 'pending',
        'incidentDate' => $validated['incidentDate'],
        'images' => !empty($imagesPaths) ? json_encode($imagesPaths) : null,
    ]);
   
    // إرسال الإيميل
    Mail::raw(
        "Your complaint has been submitted successfully.\nTracking Code: {$tracking_code}",
        function ($message) use ($user) {
            $message->to($user->email)
                    ->subject('Complaint Tracking Code');
        }
    );

    return response()->json([
        'message' => 'Complaint sent successfully. Please check your email for tracking code.'
    ], 201);
    
}


/*
public function store(Request $request)
{
    $user = auth()->user();

    if (!$user) {
        return response()->json([
            'message' => 'You must login first'
        ], 401);
    }

    $validated = $request->validate([
        'busNumber' => 'required|exists:buses,busNumber',
        'type' => 'required|string',
        'description' => 'required|string',
        'incidentDate' => 'required|date',
    ]);

    // تحويل نوع الشكوى من عربي لإنجليزي
    $typeMap = [
        'تأخير' => 'delay',
        'نظافة' => 'cleanliness',
        'امان' => 'safety',
        'أمان' => 'safety',
        'السائق' => 'driver',
        'سائق' => 'driver',
    ];

    $type = $typeMap[$validated['type']] ?? 'others';

    // جلب الباص حسب الرقم
    $bus = Bus::where('busNumber', $validated['busNumber'])->firstOrFail();

    // توليد tracking code فريد (مثل: A7K2P9)
    do {
        $tracking_code = strtoupper(Str::random(6));
    } while (Complaint::where('tracking_code', $tracking_code)->exists());

    // إنشاء الشكوى
    $complaint = Complaint::create([
        'uuid' => Str::uuid(),
        'tracking_code' => $tracking_code,
        'bus_id' => $bus->id,
        'user_id' => $user->id,
        'type' => $type,
        'description' => $validated['description'],
        'status' => 'pending',
        'incidentDate' => $validated['incidentDate'],
    ]);

    return response()->json([
        'message' => 'Complaint sent successfully',
        'tracking_id' => $complaint->tracking_code
    ], 201);
}

 */
}
