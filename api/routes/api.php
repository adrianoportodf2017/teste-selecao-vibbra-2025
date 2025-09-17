<?php

// routes/api.php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DealController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\MeController;
use App\Http\Controllers\DealPhotoController;


Route::post('/authenticate', [AuthController::class, 'login']);
Route::post('/authenticate/sso', [AuthController::class, 'sso']);
Route::get('/deal-photo/{photo}', [DealPhotoController::class, 'show'])
->name('deal-photo.show');
Route::middleware('auth:sanctum')->group(function () {
  // Users (perfil)
  Route::get('/user/{id}', [AuthController::class, 'show']);
  Route::post('/user', [AuthController::class, 'store']);
  Route::put('/user/{id}', [AuthController::class, 'update']);

  // Deals
  Route::get('/deal/{id}', [DealController::class, 'show']);
  Route::post('/deal/search', [DealController::class, 'search']);  
  Route::post('/deal', [DealController::class, 'store']);
  Route::put('/deal/{id}', [DealController::class, 'update']);
  Route::delete('/deal/{id}', [DealController::class, 'destroy']);

 

  // Me (minhas negociações e onde interagi)
  Route::get('/me/deals', [MeController::class, 'myDeals']);
  Route::get('/me/offers', [MeController::class, 'myOfferDeals']);

  // Bids
  Route::get('/deal/{id}/bid', [BidController::class, 'index']);
  Route::get('/deal/{id}/bid/{bidId}', [BidController::class, 'show']);
  Route::post('/deal/{id}/bid', [BidController::class, 'store']);
  Route::put('/deal/{id}/bid/{bidId}', [BidController::class, 'update']);
 

  // Messages
  Route::get('/deal/{id}/message', [MessageController::class, 'index']);
  Route::get('/deal/{id}/message/{messageId}', [MessageController::class, 'show']);
  Route::post('/deal/{id}/message', [MessageController::class, 'store']);
  Route::put('/deal/{id}/message/{messageId}', [MessageController::class, 'update']);
  Route::get ('/deal/{dealId}/conversations',      [MessageController::class, 'conversations']);   // lista de conversas (dono)
  Route::post('/deal/{dealId}/message/read',       [MessageController::class, 'markRead']); 

  // Delivery
  Route::get('/deal/{id}/delivery', [DeliveryController::class, 'show']);
  Route::post('/deal/{id}/delivery', [DeliveryController::class, 'calculate']);

  // Invites
  Route::get   ('/invites',                [InviteController::class, 'index']);
  Route::get   ('/invites/{inviteId}',     [InviteController::class, 'show']);
  Route::post  ('/invites',                [InviteController::class, 'store']);
  Route::put   ('/invites/{inviteId}',     [InviteController::class, 'update']);
  Route::delete('/invites/{inviteId}',     [InviteController::class, 'destroy']);
});
