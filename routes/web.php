<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
<<<<<<< HEAD
    return view('welcome');
});
=======
    return redirect()->away(env('FRONTEND_URL', 'http://localhost:3000'));
});
>>>>>>> 38073db05bf808771e1b290d3dbbf1ab12c397b3
