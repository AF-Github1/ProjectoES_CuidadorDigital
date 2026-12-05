<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response('Cuidador Digital', 200))->name('home');
