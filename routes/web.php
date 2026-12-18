<?php

use Illuminate\Support\Facades\Route;

// Arahkan bookmark lama /admin ke root panel agar URL tetap netral untuk semua role.
Route::redirect('/admin', '/');
