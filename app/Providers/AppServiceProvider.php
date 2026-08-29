<?php

namespace App\Providers;

use App\Models\BookLoan;
use App\Models\UserDownload;
use App\Observers\BookLoanObserver;
use App\Observers\UserDownloadObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        BookLoan::observe(BookLoanObserver::class);
        UserDownload::observe(UserDownloadObserver::class);
    }
}
