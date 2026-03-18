<?php

use App\Http\Controllers\MuxController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MuxController::class, 'index'])->name('home');
Route::post('/mux/live-streams/start', [MuxController::class, 'startLive'])->name('mux.live-streams.start');
Route::post('/mux/live-streams/stop', [MuxController::class, 'stopLive'])->name('mux.live-streams.stop');
Route::get('/{playbackId}', [MuxController::class, 'showPlayback'])
    ->where('playbackId', '[A-Za-z0-9_\-]+')
    ->name('mux.playback.show');
