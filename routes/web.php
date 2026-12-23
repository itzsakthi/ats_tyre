<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FleetController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TmcController;
use App\Http\Controllers\TyreController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/search', SearchController::class)->name('search');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard,read')
        ->name('dashboard');

    Route::get('/alerts', [AlertController::class, 'index'])
        ->middleware('permission:alerts,read')
        ->name('alerts.index');
    Route::post('/alerts/{alert}/resolve', [AlertController::class, 'resolve'])
        ->middleware('permission:alerts,update')
        ->name('alerts.resolve');

    Route::middleware('admin')->group(function () {
        Route::get('/tmcs', [TmcController::class, 'index'])->name('tmcs.index');
        Route::post('/tmcs', [TmcController::class, 'store'])->name('tmcs.store');
        Route::put('/tmcs/{tmc}', [TmcController::class, 'update'])->name('tmcs.update');
        Route::delete('/tmcs/{tmc}', [TmcController::class, 'destroy'])->name('tmcs.destroy');

        Route::get('/fleets', [FleetController::class, 'index'])->name('fleets.index');
        Route::post('/fleets', [FleetController::class, 'store'])->name('fleets.store');
        Route::put('/fleets/{fleet}', [FleetController::class, 'update'])->name('fleets.update');
        Route::delete('/fleets/{fleet}', [FleetController::class, 'destroy'])->name('fleets.destroy');
    });

    Route::get('/vehicles', [VehicleController::class, 'index'])
        ->middleware('permission:vehicles,read')
        ->name('vehicles.index');
    Route::post('/vehicles', [VehicleController::class, 'store'])
        ->middleware('permission:vehicles,create')
        ->name('vehicles.store');
    Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show'])
        ->middleware('permission:vehicles,read')
        ->name('vehicles.show');
    Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])
        ->middleware('permission:vehicles,update')
        ->name('vehicles.update');
    Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])
        ->middleware('permission:vehicles,delete')
        ->name('vehicles.destroy');

    Route::get('/inspections', [InspectionController::class, 'index'])
        ->middleware('permission:inspections,read')
        ->name('inspections.index');
    Route::get('/inspections/vehicle-context/{vehicle}', [InspectionController::class, 'vehicleContext'])
        ->middleware('permission:inspections,read')
        ->name('inspections.vehicle-context');
    Route::post('/inspections', [InspectionController::class, 'store'])
        ->middleware('permission:inspections,create')
        ->name('inspections.store');
    Route::get('/inspections/{inspection}', [InspectionController::class, 'show'])
        ->middleware('permission:inspections,read')
        ->name('inspections.show');
    Route::put('/inspections/{inspection}', [InspectionController::class, 'update'])
        ->middleware('permission:inspections,update')
        ->name('inspections.update');
    Route::post('/inspections/{inspection}/approve', [InspectionController::class, 'approve'])
        ->middleware('permission:inspections,approve')
        ->name('inspections.approve');
    Route::delete('/inspections/{inspection}', [InspectionController::class, 'destroy'])
        ->middleware('permission:inspections,delete')
        ->name('inspections.destroy');
    Route::get('/inspections/{inspection}/report', [InspectionController::class, 'report'])
        ->middleware('permission:inspections,read')
        ->name('inspections.report');

    Route::get('/tyres', [TyreController::class, 'index'])
        ->middleware('permission:tyres,read')
        ->name('tyres.index');
    Route::post('/tyres', [TyreController::class, 'store'])
        ->middleware('permission:tyres,create')
        ->name('tyres.store');
    Route::put('/tyres/{tyre}', [TyreController::class, 'update'])
        ->middleware('permission:tyres,update')
        ->name('tyres.update');
    Route::delete('/tyres/{tyre}', [TyreController::class, 'destroy'])
        ->middleware('permission:tyres,delete')
        ->name('tyres.destroy');

    Route::get('/maintenance', [MaintenanceController::class, 'index'])
        ->middleware('permission:maintenance,read')
        ->name('maintenance.index');
    Route::post('/maintenance', [MaintenanceController::class, 'store'])
        ->middleware('permission:maintenance,create')
        ->name('maintenance.store');
    Route::put('/maintenance/{maintenanceSchedule}', [MaintenanceController::class, 'update'])
        ->middleware('permission:maintenance,update')
        ->name('maintenance.update');
    Route::post('/maintenance/{maintenanceSchedule}/complete', [MaintenanceController::class, 'complete'])
        ->middleware('permission:maintenance,update')
        ->name('maintenance.complete');
    Route::delete('/maintenance/{maintenanceSchedule}', [MaintenanceController::class, 'destroy'])
        ->middleware('permission:maintenance,delete')
        ->name('maintenance.destroy');
    Route::get('/maintenance/history', [MaintenanceController::class, 'history'])
        ->middleware('permission:maintenance,read')
        ->name('maintenance.history');

    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware('permission:reports,read')
        ->name('reports.index');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])
        ->middleware('permission:reports,read')
        ->name('reports.export.pdf');
    Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])
        ->middleware('permission:reports,read')
        ->name('reports.export.csv');

    Route::get('/users', [UserController::class, 'index'])
        ->middleware('permission:users,read')
        ->name('users.index');
    Route::post('/users', [UserController::class, 'store'])
        ->middleware('permission:users,create')
        ->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])
        ->middleware('permission:users,update')
        ->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])
        ->middleware('permission:users,delete')
        ->name('users.destroy');

    Route::get('/roles', [RoleController::class, 'index'])
        ->middleware('permission:roles,read')
        ->name('roles.index');
    Route::post('/roles', [RoleController::class, 'store'])
        ->middleware('permission:roles,create')
        ->name('roles.store');
    Route::put('/roles/{role}', [RoleController::class, 'update'])
        ->middleware('permission:roles,update')
        ->name('roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])
        ->middleware('permission:roles,delete')
        ->name('roles.destroy');

    Route::get('/settings', [ModuleController::class, 'settings'])
        ->middleware('permission:settings,read')
        ->name('settings.index');
    Route::post('/settings', [ModuleController::class, 'updateSettings'])
        ->middleware('permission:settings,update')
        ->name('settings.update');
});
