<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\RoomBoard;
use Illuminate\Support\Facades\Auth;
use App\Livewire\Dashboard;
use App\Livewire\CheckOut;
use App\Livewire\ReservationForm;
use App\Livewire\ServiceBoard;
use App\Livewire\GuestDirectory;

Route::view('/', 'welcome');

Route::get('/dashboard', Dashboard::class)->middleware('auth')->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::get('/semaforo', RoomBoard::class)->middleware('auth')->name('rooms.board');

Route::get('/servicios', ServiceBoard::class)->middleware('auth')->name('services.board');

Route::get('/huespedes', GuestDirectory::class)->middleware('auth')->name('guests.index');

Route::post('/salir', function () {
    Auth::guard('web')->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('hotel.logout');

require __DIR__.'/auth.php';

Route::middleware('auth')->group(function () {
    Route::get('/check-in', ReservationForm::class)->name('checkin.new');
    Route::get('/check-in/{reservation}', ReservationForm::class)->name('checkin.show');
    Route::get('/check-out', CheckOut::class)->name('checkout');
});
