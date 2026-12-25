<?php

namespace Workbench\App\Providers;

use Frankl1nDev\Drive\Facades\Drive;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Application de démonstration : n'importe quel visiteur est connecté avec le
 * même compte. À ne jamais reprendre dans une vraie application.
 */
class WorkbenchServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::middleware('web')->group(function () {
            Route::get('/', function () {
                $user = User::query()->where('email', 'demo@example.com')->first()
                    ?? tap((new User)->forceFill([
                        'name' => 'Démo',
                        'email' => 'demo@example.com',
                        'password' => 'inutilisable',
                    ]))->save();
                Auth::login($user);

                return redirect()->route('drive.index');
            })->name('login');

            Route::prefix('drive')->middleware('auth')->group(fn () => Drive::routes());
            Route::prefix('s')->group(fn () => Drive::shareRoutes());
        });
    }
}
