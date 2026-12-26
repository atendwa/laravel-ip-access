<?php

declare(strict_types=1);

use Atendwa\Whitelist\Http\Controllers\TrustDeviceController;
use Atendwa\Whitelist\Support\DeviceCookie;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'throttle:30,1'])
    ->prefix(DeviceCookie::PATH)
    ->controller(TrustDeviceController::class)
    ->group(function (): void {
        Route::get('{link}', 'show')->name('whitelist.trust');
        Route::post('{link}', 'store');
    });
