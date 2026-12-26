<?php

namespace App\Providers;

use App\Enums\ContentCategory;
use App\Models\ArsipBem;
use App\Models\InformasiRuangan;
use App\Models\ProfilBem;
use App\Models\SuratOrmawa;
use App\Models\User;
use App\Policies\ArsipBemPolicy;
use App\Policies\InformasiRuanganPolicy;
use App\Policies\OrmawaAccountPolicy;
use App\Policies\ProfilBemPolicy;
use App\Policies\SuratOrmawaPolicy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewContract;
use Throwable;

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
        Gate::policy(SuratOrmawa::class, SuratOrmawaPolicy::class);
        Gate::policy(User::class, OrmawaAccountPolicy::class);
        Gate::policy(ProfilBem::class, ProfilBemPolicy::class);
        Gate::policy(InformasiRuangan::class, InformasiRuanganPolicy::class);
        Gate::policy(ArsipBem::class, ArsipBemPolicy::class);

        View::composer('partials.public-footer', function (ViewContract $view): void {
            if ($view->offsetExists('footerKontak')) {
                return;
            }

            $existingKontak = $view->offsetExists('kontak') ? $view->offsetGet('kontak') : null;
            if ($existingKontak instanceof Collection) {
                $view->with('footerKontak', $existingKontak);

                return;
            }

            $footerKontak = collect();

            try {
                if (Schema::hasTable('profil_bem')) {
                    $footerKontak = ProfilBem::query()
                        ->where('is_published', true)
                        ->where('kategori_konten', ContentCategory::KONTAK->value)
                        ->orderBy('id_profil')
                        ->get();
                }
            } catch (Throwable) {
                $footerKontak = collect();
            }

            $view->with('footerKontak', $footerKontak);
        });
    }
}
