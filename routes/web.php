<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ConsoleController;
Route::get('/login',[ConsoleController::class,'loginPage'])->name('login');
Route::post('/login',[ConsoleController::class,'login'])->middleware('throttle:5,1');
Route::post('/logout',[ConsoleController::class,'logout'])->middleware('auth');
Route::middleware('auth')->group(function () {
 Route::get('/',[ConsoleController::class,'home'])->name('home');
 Route::get('/history',[ConsoleController::class,'history'])->name('history');
 Route::get('/history/{history}',[ConsoleController::class,'showHistory'])->name('history.show');
 Route::get('/activities/{activity}',[ConsoleController::class,'show'])->name('activities.show');
 Route::post('/activities',[ConsoleController::class,'store'])->name('activities.store');
 Route::put('/activities/{activity}',[ConsoleController::class,'update'])->name('activities.update');
 Route::patch('/activities/{activity}/complete',[ConsoleController::class,'complete'])->name('activities.complete');
 Route::patch('/activities/{activity}/cancel',[ConsoleController::class,'cancel'])->name('activities.cancel');
 Route::delete('/activities/{activity}',[ConsoleController::class,'destroy'])->name('activities.destroy');
 Route::get('/administration',[ConsoleController::class,'admin'])->name('admin');
 Route::post('/administration/users',[ConsoleController::class,'createUser'])->name('users.create');
 Route::put('/administration/users/{user}/password',[ConsoleController::class,'resetPassword'])->name('users.password');
});
