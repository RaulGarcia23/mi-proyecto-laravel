<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AjusteService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        Paginator::useBootstrapFive();
        Carbon::setLocale(config('app.locale'));
        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        Gate::before(fn (User $usuario) => $usuario->hasRole('admin') ? true : null);

        Blade::directive('euros', fn (string $expresion) => "<?php echo e(\\App\\Support\\Moneda::formatear({$expresion})); ?>");

        $this->app->make(AjusteService::class)->aplicarAConfig();
    }
}
