<?php

use Illuminate\Support\Facades\Route;

require __DIR__.'/admin.php';

Route::view('/{any?}', 'app')->where('any', '^(?!api|admin|storage|images|build|up).*$')->name('spa');
