<?php

use App\Http\Controllers\{AuthController, CompanyController, PasswordResetController};
use App\Http\Middleware\ResolveCompany;
use App\Http\Middleware\RequireCompanyOwner;
use App\Http\Controllers\{CitySettingsController, DistrictSettingsController, CategorySettingsController, ContractorSettingsController, PolicySettingsController};
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/companies');
Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AuthController::class, 'registration'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
    Route::get('/companies/create', [CompanyController::class, 'create'])->name('companies.create');
    Route::post('/companies', [CompanyController::class, 'store'])->name('companies.store');
    Route::get('/companies/{company:public_id}', [CompanyController::class, 'workspace'])
        ->middleware(ResolveCompany::class)->name('companies.workspace');
    Route::post('/companies/{company:public_id}/select', [CompanyController::class, 'select'])
        ->middleware(ResolveCompany::class)->name('companies.select');

    Route::prefix('/companies/{company:public_id}/settings')
        ->middleware([ResolveCompany::class, RequireCompanyOwner::class])->group(function (): void {
            Route::get('/cities', [CitySettingsController::class,'index'])->name('settings.cities');
            Route::post('/cities', [CitySettingsController::class,'store'])->name('settings.cities.store');
            Route::patch('/cities/{city}', [CitySettingsController::class,'update'])->name('settings.cities.update');
            Route::get('/cities/{city}/districts', [DistrictSettingsController::class,'index'])->name('settings.districts');
            Route::post('/cities/{city}/districts', [DistrictSettingsController::class,'store'])->name('settings.districts.store');
            Route::patch('/cities/{city}/districts/{district}', [DistrictSettingsController::class,'update'])->name('settings.districts.update');
            Route::get('/categories', [CategorySettingsController::class,'index'])->name('settings.categories');
            Route::post('/categories', [CategorySettingsController::class,'store'])->name('settings.categories.store');
            Route::patch('/categories/{category}', [CategorySettingsController::class,'update'])->name('settings.categories.update');
            Route::put('/categories/{category}/cities/{city}', [CategorySettingsController::class,'availability'])->name('settings.categories.availability');
            Route::get('/contractors', [ContractorSettingsController::class,'index'])->name('settings.contractors');
            Route::post('/contractors', [ContractorSettingsController::class,'store'])->name('settings.contractors.store');
            Route::get('/contractors/{contractor}', [ContractorSettingsController::class,'show'])->name('settings.contractors.show');
            Route::patch('/contractors/{contractor}', [ContractorSettingsController::class,'update'])->name('settings.contractors.update');
            Route::post('/contractors/{contractor}/coverage', [ContractorSettingsController::class,'addCoverage'])->name('settings.coverage.store');
            Route::patch('/contractors/{contractor}/coverage/{coverage}', [ContractorSettingsController::class,'updateCoverage'])->name('settings.coverage.update');
            Route::delete('/contractors/{contractor}/coverage/{coverage}', [ContractorSettingsController::class,'removeCoverage'])->name('settings.coverage.remove');
            Route::get('/distribution', [PolicySettingsController::class,'index'])->name('settings.policy');
            Route::put('/distribution', [PolicySettingsController::class,'update'])->name('settings.policy.update');
        });
});
