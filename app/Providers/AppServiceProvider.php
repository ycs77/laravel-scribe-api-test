<?php

namespace App\Providers;

use App\Support\Scribe\FixedBase31Generator;
use App\Support\Scribe\FixedBaseGenerator;
use Illuminate\Support\ServiceProvider;
use Knuckles\Scribe\Writing\OpenApiSpecGenerators\Base31Generator;
use Knuckles\Scribe\Writing\OpenApiSpecGenerators\BaseGenerator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->registerPatchedScribeGenerators();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }

    protected function registerPatchedScribeGenerators()
    {
        $this->app->bind(BaseGenerator::class, FixedBaseGenerator::class);
        $this->app->bind(Base31Generator::class, FixedBase31Generator::class);
    }
}
