<?php

namespace App\Providers;

use App\Mail\Transport\GmailApiTransport;
use App\Models\Category;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Mail::extend('gmail_api', static fn () => new GmailApiTransport);

        View::composer('*', function ($view) {
            $view->with('categories', Category::orderBy('name')->pluck('name')->all());
            $view->with('isStaff', Auth::user()?->role === 'staff');
        });
    }
}
