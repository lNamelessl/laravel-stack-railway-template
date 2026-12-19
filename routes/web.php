<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// Starter stack change: the kit also required a verified email here. This stack
// ships without a mail server, so signing in is enough.
Route::middleware(['auth'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/spike.php';
