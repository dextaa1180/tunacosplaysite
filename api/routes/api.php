<?php

use App\Http\Controllers\Api\GalleryController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->controller(GalleryController::class)->group(function (): void {
    Route::get('posts', 'posts');
    Route::get('posts/{slug}', 'post');
    Route::get('rankings', 'rankings');
    Route::get('cosplayers', 'cosplayers');
    Route::get('cosplayers/{slug}', 'cosplayer');
    Route::get('categories', 'categories');
    Route::post('posts/{slug}/events', 'event')->middleware('throttle:60,1,events');
    Route::post('visits', 'visit')->middleware('throttle:120,1,visits');
});
