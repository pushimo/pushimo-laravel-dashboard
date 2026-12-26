<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Pushimo\LaravelDashboard\Http\Controllers\ConnectionController;
use Pushimo\LaravelDashboard\Http\Controllers\DashboardController;
use Pushimo\LaravelDashboard\Http\Controllers\EventsController;
use Pushimo\LaravelDashboard\Http\Controllers\NotificationsController;
use Pushimo\LaravelDashboard\Http\Controllers\SendController;
use Pushimo\LaravelDashboard\Http\Controllers\SettingsController;

Route::get('/', [DashboardController::class, 'show'])->name('home');
Route::get('help', [DashboardController::class, 'help'])->name('help');
Route::post('theme', [DashboardController::class, 'theme'])->name('theme');

Route::post('connect', [ConnectionController::class, 'connect'])->name('connect');
Route::post('disconnect', [ConnectionController::class, 'disconnect'])->name('disconnect');
Route::post('refresh', [ConnectionController::class, 'refresh'])->name('refresh');
Route::post('test', [ConnectionController::class, 'test'])->name('test');

Route::get('send', [SendController::class, 'show'])->name('send');
Route::post('send', [SendController::class, 'send'])->name('send.now');

Route::get('events', [EventsController::class, 'show'])->name('events');
Route::post('events', [EventsController::class, 'save'])->name('events.save');
Route::post('health', [EventsController::class, 'health'])->name('health');

Route::get('notifications', [NotificationsController::class, 'show'])->name('notifications');
Route::post('notifications/clear', [NotificationsController::class, 'clear'])->name('notifications.clear');

Route::get('settings', [SettingsController::class, 'show'])->name('settings');
Route::post('settings', [SettingsController::class, 'save'])->name('settings.save');
