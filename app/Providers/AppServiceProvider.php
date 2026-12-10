<?php

namespace App\Providers;

use App\Services\Discounts\Rules\CategoryDiscountRule;
use App\Services\Discounts\Rules\LoyaltyCustomerDiscountRule;
use App\Services\Discounts\Rules\QuantityDiscountRule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The discount rules DiscountEngine applies. A new kind of discount
        // is a class implementing DiscountRuleInterface, added here.
        $this->app->tag([
            CategoryDiscountRule::class,
            QuantityDiscountRule::class,
            LoyaltyCustomerDiscountRule::class,
        ], 'discount-rules');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
