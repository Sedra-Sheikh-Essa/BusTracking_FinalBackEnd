<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RouteController;
use App\Http\Controllers\Api\BusController;
use App\Http\Controllers\Api\GeocodeController;
use App\Http\Controllers\Api\StationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ComplaintController ;
use App\Http\Controllers\Api\ContactUsController ;
use App\Http\Controllers\Api\BusTrackingController;
use App\Http\Controllers\Api\EtaController;
use App\Http\Controllers\Api\DriverController;
use App\Http\Controllers\Api\TripController;
use App\Http\Controllers\Api\InsuranceController ;
use App\Http\Controllers\Api\MaintenanceController ;
use App\Http\Controllers\Api\TrackFullController ;
use App\Http\Controllers\Api\SavedPlaceController ;
use App\Http\Controllers\Api\UserController ;
use App\Http\Controllers\Api\RatingController ;










/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/


Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/send-otp', [AuthController::class, 'sendOtp']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/resend-otp', [AuthController::class, 'resendOtp']);


Route::post('/register', [AuthController::class,'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum','block.banned')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/AddComplaint', [ComplaintController::class,'store']);



Route::get('/allSavedPlaces', [SavedPlaceController::class,'index']);
Route::post('/storeSavedPlace', [SavedPlaceController::class,'store']);
Route::post('/updateSavedPlace', [SavedPlaceController::class,'update']);
Route::post('/deleteSavedPlace', [SavedPlaceController::class,'destroy']);


Route::get('/profile', [UserController::class,'index']);
Route::post('/update_profile', [UserController::class,'update']);


Route::post('/changePassword',[AuthController::class,'changePassword']);

Route::post('/storeRate', [RatingController::class,'store']);


});


Route::get('/routes', [RouteController::class,'index']);
Route::get('/buses', [BusController::class,'index']);
Route::get('/stations', [StationController::class,'index']);
Route::get('/RoutesByStation', [StationController::class,'show']);


Route::post('/geocode', [GeocodeController::class, 'getCoordinates']);
Route::post('/getRegion', [GeocodeController::class, 'getRegion']);

Route::post('/getStationsByRouteName', [RouteController::class,'getStationsByRouteName']);

Route::post('/routes/calculate-distances',
    [RouteController::class,'calculateAndStoreDistances']
);

Route::post('/track', [ComplaintController::class,'track']);
Route::post('/contactUs', [ContactUsController::class,'store']);

Route::post('/findBestRoute', [StationController::class, 'smartRoute']);

Route::post('/transferRoutes', [StationController::class, 'findBestRouteWithTransferOptimized']);


Route::post('/bus-tracking', [BusTrackingController::class,'getBusTracking'])
     ->middleware('gzip');

Route::post('/buses/route', [BusController::class,'getBusesByRouteName']);


Route::post('/buses/eta', [EtaController::class, 'getBusesBetweenStationsByUuid']);
Route::get('/find-buses', [BusTrackingController::class,'simulateRoute']);

Route::get('/route-segment2', [RouteController::class, 'segmentApplication']);
Route::get('/route-full2', [RouteController::class, 'fullApplication']);


Route::get('/route-segment', [RouteController::class, 'segment']);
Route::get('/route-full', [RouteController::class, 'full']);

Route::get('/RatingForApp', [RatingController::class,'RatingForApp']);

Route::post('/GetInfoByBusNumber', [BusController::class,'GetInfoByBusNumber']);
Route::get('/ActiveBuses', [BusController::class,'ActiveBuses']);
Route::get('/NumberBusesTotal', [BusController::class,'NumberBusesTotal']);
Route::get('/tripsPerDay', [TripController::class,'tripsPerDay']);


Route::get('/allDriver', [DriverController::class,'index']);
Route::post('/storeDriver', [DriverController::class,'store']);
Route::get('/showDriverById', [DriverController::class,'show']);
Route::post('/updateDriver', [DriverController::class,'update']);
Route::post('/DeleteDriver', [DriverController::class,'destroy']);

Route::get('/allBus', [BusController::class,'index']);
Route::post('/storeBus', [BusController::class,'store']);
Route::get('/showBusById', [BusController::class,'show']);
Route::post('/updateBus', [BusController::class,'update']);
Route::post('/DeleteBus', [BusController::class,'destroy']);

Route::get('/allRoute', [RouteController::class,'index']);
Route::post('/storeRoute', [RouteController::class,'store']);
Route::get('/showRouteById', [RouteController::class,'show']);
Route::post('/updateRoute', [RouteController::class,'update']);
Route::post('/DeleteRoute', [RouteController::class,'destroy']);

Route::get('/drivers/ranking', [DriverController::class, 'topBottomDrivers']);
Route::get('/bus-count', [TripController::class,'busCountStructured']);
Route::post('/select-route', [RouteController::class,'selectRoute']);
Route::get('/topRoutes', [RouteController::class,'topRoutes']);
Route::get('/route-efficiency', [RouteController::class,'routeEfficiency']);

Route::get('/allInsurance', [InsuranceController::class,'index']);
Route::post('/storeInsurance', [InsuranceController::class,'store']);
Route::get('/showInsuranceByBusId', [InsuranceController::class,'show']);
Route::post('/updateInsurance', [InsuranceController::class,'update']);
Route::post('/DeleteInsurance', [InsuranceController::class,'destroy']);

Route::get('/allMaintenance', [MaintenanceController::class,'index']);
Route::post('/storeMaintenance', [MaintenanceController::class,'store']);
Route::get('/showMaintenanceByBusId', [MaintenanceController::class,'show']);
Route::post('/updateMaintenance', [MaintenanceController::class,'update']);
Route::post('/DeleteMaintenance', [MaintenanceController::class,'destroy']);
 
Route::get('/getAlerts', [RouteController::class,'Alerts']);

Route::post('/storeStation', [StationController::class,'store']);
Route::post('/updateStation', [StationController::class,'update']);
Route::post('/DeleteStation', [StationController::class,'destroy']);

Route::get('/availableDrivers', [DriverController::class, 'getAvailableDrivers']);
Route::get('/getComplaints', [ComplaintController::class,'index']);
Route::post('/ResponseComplaint', [ComplaintController::class,'update']);
Route::post('/CancelComplaint', [ComplaintController::class,'cancel']);
Route::post('/resolveComplaint', [ComplaintController::class,'resolve']);


Route::get('/reports/topBusesWork', [TripController::class,'topBuses']);
Route::get('/reports/trip-durations', [TripController::class,'tripDurations']);




Route::post('/routeStation', [RouteController::class,'routeStation']);
Route::get('/getActiveBusesFullPolyine', [TrackFullController::class,'simulateAllRoutes']);


Route::get('/allRate', [RatingController::class,'index']);

Route::get('/allUsers', [UserController::class,'allUser']);
Route::post('/blockUser', [UserController::class,'block']);
Route::post('/unblockUser', [UserController::class,'unblock']);



Route::get('/traffic', [BusTrackingController::class,'predictTraffic']);
//Route::get('/reports/weeklyStopsReport', [TrackFullController::class,'weeklyStopsReport']);
Route::get('/reports/weeklyDelayReport', [TrackFullController::class,'weeklyDelayReport']);



Route::post('/increment-selection', [RouteController::class, 'incrementSelectionCount']);
Route::post('/store-trip', [TripController::class, 'store']); 
Route::post('/delete-trip', [TripController::class, 'destroy']); 


Route::get('/CountRoute', [RouteController::class,'CountRoute']);

Route::post('/RatingForDriver', [RatingController::class,'RatingForDriver']);
Route::post('/DeleteRate', [RatingController::class,'destroy']);






