<?php

use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\TicketController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

//route group 

Route::middleware( 'auth:sanctum')->group(function () {
  //get user
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    //logout
    Route::post('/logout', [App\Http\Controllers\Api\AuthController::class, 'logout']);

    //get event index
    route::get('/events', [EventController::class, 'index']);

    //get event detail
    Route::get('/event/{eventId}', [EventController::class, 'show']);

    //Admin only
    Route::group(['middleware' => ['role:admin']], function () {
        //create event
        Route::post( '/event', [EventController::class, 'store']);
        //update event
        Route::put( '/event/{eventId}', [EventController::class, 'update']);
        //Delete event
        Route::delete('/event/{eventId}', [EventController::class, 'delete']);
        //get ticket list by event
        Route::get('/event/{eventId}/tickets', [TicketController::class, 'indexByEvent']);
        //Check in
        Route::patch('/checkin', [TicketController::class, 'checkIn']);
        });
        
        //Attendee only
        Route::group(['middleware' => ['role:attendee']], function () {
            Route::post(('/event/{eventId}/reserve'), [TicketController::class, 'store']);
            //my ticket list
            Route::get('/my-tickets', [TicketController::class, 'indexByUser']);
            //cancel ticket
            Route::patch('/ticket/{ticketId}/cancel', [TicketController::class, 'cancel']);
    });



    //event
    Route::post('/events', [EventController::class, 'store']);
}); 

Route::group([], function () {
    //register
    Route::post('/register', [App\Http\Controllers\Api\AuthController::class, 'register']);
    //login
    Route::post('/login', [App\Http\Controllers\Api\AuthController::class, 'login']);
});

