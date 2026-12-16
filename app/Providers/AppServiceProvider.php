<?php

namespace App\Providers;

use App\Enums\Rol;
use App\Models\Usuario;
use App\Services\Ecf\ProveedorEcf;
use App\Services\Ecf\ProveedorEcfPruebas;
use App\Support\Formato;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Proveedor de e-CF según configuración (punto abierto 5).
        $this->app->bind(ProveedorEcf::class, fn () => match (config('csg.ecf.proveedor')) {
            default => new ProveedorEcfPruebas,
        });
    }

    public function boot(): void
    {
        // «Gerencia ve todo».
        Gate::before(fn (Usuario $usuario) => $usuario->rol === Rol::GERENCIA ? true : null);

        // API del portal: límite de peticiones por token.
        RateLimiter::for('portal', fn (Request $request) => Limit::perMinute((int) config('csg.api.peticiones_por_minuto', 60))
            ->by($request->user()?->currentAccessToken()?->id ?: $request->ip()));

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));

        Blade::directive('dinero', fn ($expr) => "<?php echo e(\\App\\Support\\Formato::dinero({$expr})); ?>");
        Blade::directive('fecha', fn ($expr) => "<?php echo e(\\App\\Support\\Formato::fecha({$expr})); ?>");
    }
}
