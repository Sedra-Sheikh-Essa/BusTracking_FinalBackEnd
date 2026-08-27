<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Saved_place;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
class SavedPlaceController extends Controller
{
    /* Display a listing of the resource.
     */
    public function index()
    {
        try {
            $user = auth()->user();

            if (!$user) {
                return response()->json([
                    'message' => 'You must login first'
                ], 401);
            }
/**  @var \App\Models\User $user */
            $places = $user->savedPlaces()->latest()->get();

            return response()->json($places);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error fetching places: ' . $e->getMessage()
            ], 500);
        }
    }

    /* Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            // ✅ طباعة البيانات للتصحيح
            Log::info('Store request data:', $request->all());

            $validator = Validator::make($request->all(), [
                'type' => 'required|in:المنزل,المكتب,المفضلة,غير ذلك',
                'address' => 'nullable|string|max:500', // 👈 زيادة الحد الأقصى
                'Latitude' => 'required|numeric|between:-90,90',
                'Longitude' => 'required|numeric|between:-180,180',
            ]);

            if ($validator->fails()) {
                Log::error('Validation failed:', $validator->errors()->toArray());
                return response()->json([
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors()
                ], 422);
            }

            $userId = Auth::id();
            if (!$userId) {
                return response()->json([
                    'message' => 'User not authenticated'
                ], 401);
            }

            // ✅ تأكد من أن address ليس null
            $address = $request->address ?? '';

            $saved_place = Saved_place::create([
                'user_id' => $userId,
                'type' => $request->type,
                'address' => $address,
                'Latitude' => $request->Latitude,
                'Longitude' => $request->Longitude,
            ]);

            Log::info('Place created successfully:', $saved_place->toArray());

            return response()->json([
                'message' => 'Created successfully',
                'data' => $saved_place
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error saving place:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Error saving place: ' . $e->getMessage()
            ], 500);
        }
    }

    /* Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            Log::info('Update request data:', $request->all());

            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:saved_places,id',
                'type' => 'required|in:المنزل,المكتب,المفضلة,غير ذلك',
                'address' => 'nullable|string|max:500', // 👈 زيادة الحد الأقصى
                'Latitude' => 'required|numeric|between:-90,90',
                'Longitude' => 'required|numeric|between:-180,180',
            ]);

            if ($validator->fails()) {
                Log::error('Validation failed:', $validator->errors()->toArray());
                return response()->json([
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors()
                ], 422);
            }

            $saved_place = Saved_place::findOrFail($request->id);
            if ($saved_place->user_id != Auth::id()) {
                return response()->json([
                    'message' => 'You are not authorized to update this place'
                ], 403);
            }

            $address = $request->address ?? '';

            $saved_place->update([
                'type' => $request->type,
                'address' => $address,
                'Latitude' => $request->Latitude,
                'Longitude' => $request->Longitude,
            ]);

            Log::info('Place updated successfully:', $saved_place->toArray());

            return response()->json([
                'message' => 'Updated successfully',
                'data' => $saved_place
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error updating place:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Error updating place: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:saved_places,id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => $validator->errors()->first()
                ], 422);
            }

            $saved_place = Saved_place::findOrFail($request->id);

            if ($saved_place->user_id != Auth::id()) {
                return response()->json([
                    'message' => 'You are not authorized to delete this place'
                ], 403);
            }

            $saved_place->delete();

            return response()->json([
                'message' => 'Deleted successfully'
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error deleting place:', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Error deleting place: ' . $e->getMessage()
            ], 500);
        }
    }
}
