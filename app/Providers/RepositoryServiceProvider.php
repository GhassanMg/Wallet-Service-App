<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\Wallet\WalletRepositoryInterface;
use App\Repositories\Wallet\Eloquent\WalletRepository;
use App\Repositories\Transaction\TransactionRepositoryInterface;
use App\Repositories\Transaction\Eloquent\TransactionRepository;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Bind Wallet Repository
        $this->app->bind(
            WalletRepositoryInterface::class,
            WalletRepository::class
        );

        // Bind Transaction Repository
        $this->app->bind(
            TransactionRepositoryInterface::class,
            TransactionRepository::class
        );
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
