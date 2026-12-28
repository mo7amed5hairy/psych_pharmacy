<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'draft-admin' => \App\Http\Middleware\DraftAdminMiddleware::class,
            'medical-supply' => \App\Http\Middleware\EnsureMedicalSupplyUser::class,
            'block-medical-supply' => \App\Http\Middleware\BlockMedicalSupplyUsers::class,
        ]);

        // Guests in the medical-supply area go to the medical-supply login page,
        // not the normal pharmacy login page.
        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            return $request->is('medical-supply', 'medical-supply/*')
                ? route('medical-supply.login')
                : route('login');
        });

        // Marks a draft as finalized right after its real controller saved the data.
        $middleware->web(append: [
            \App\Http\Middleware\FinalizeDraftAfterSave::class,
            \App\Http\Middleware\RunAutomaticMaintenance::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
