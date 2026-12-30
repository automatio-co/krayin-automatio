<?php

use Automatio\Krayin\Http\PanelController;
use Automatio\Krayin\Http\SettingsController;
use Illuminate\Support\Facades\Route;

// Long names: Krayin ties short ones such as {type} to its own models.
Route::post('automatio/{automatio_record}/{automatio_id}', [PanelController::class, 'ask'])
    ->whereIn('automatio_record', ['lead', 'person'])
    ->whereNumber('automatio_id')
    ->name('admin.automatio.ask');

Route::prefix('settings/automatio')->controller(SettingsController::class)->group(function () {
    Route::get('', 'index')->name('admin.settings.automatio.index');
    Route::post('', 'store')->name('admin.settings.automatio.store');
    Route::delete('', 'destroy')->name('admin.settings.automatio.destroy');
});
