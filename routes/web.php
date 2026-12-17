<?php

use App\Http\Controllers\RundownController;
use Illuminate\Support\Facades\Route;

Route::get('/', [RundownController::class, 'index'])->name('rundown.index');
Route::get('/export/word', [RundownController::class, 'exportWord'])->name('rundown.export.word');

Route::post('/events', [RundownController::class, 'storeEvent'])->name('events.store');
Route::put('/event', [RundownController::class, 'updateEvent'])->name('event.update');
Route::delete('/events/{event}', [RundownController::class, 'destroyEvent'])->name('events.destroy');

Route::post('/items', [RundownController::class, 'storeItem'])->name('items.store');
Route::put('/items/{item}', [RundownController::class, 'updateItem'])->name('items.update');
Route::delete('/items/{item}', [RundownController::class, 'destroyItem'])->name('items.destroy');
Route::post('/items/{item}/move', [RundownController::class, 'moveItem'])->name('items.move');
