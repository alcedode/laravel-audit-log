<?php

declare(strict_types=1);

use Alcedo\AuditLog\Http\Controllers\AuditDashboardController;
use Illuminate\Support\Facades\Route;

/** @var list<string> $middleware */
$middleware = array_values(array_map('strval', (array) config('audit-log.dashboard.middleware', ['web', 'auth'])));

Route::middleware($middleware)
    ->prefix('audit-log/api')
    ->group(static function (): void {
        Route::get('/events', [AuditDashboardController::class, 'index'])->name('audit-log.api.index');
        Route::get('/events/{id}', [AuditDashboardController::class, 'show'])->whereNumber('id')->name('audit-log.api.show');
        Route::get('/export', [AuditDashboardController::class, 'export'])->name('audit-log.api.export');
    });
