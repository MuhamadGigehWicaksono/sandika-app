<?php

namespace App\Providers;

use App\Services\Alias;
use App\Services\Kripto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Alias::class, fn () => new Alias((string) config('camellia.key')));
        $this->app->singleton(Kripto::class, fn () => new Kripto((string) config('camellia.key')));
    }

    public function boot(): void
    {
        View::composer(['layouts.app', 'tulis.index', 'akun.index'], function ($view) {
            if ($user = Auth::user()) {
                $view->with('saya', (object) [
                    'alias' => $user->alias(),
                    'peran' => $user->peran,
                    'nomor_induk' => $user->nomorIndukSamar(),
                    'email' => $user->emailSamar(),
                ]);
            }
        });

        View::composer('layouts.admin', function ($view) {
            if ($user = Auth::user()) {
                $view->with([
                    'admin' => $user->email,
                    // Tabel aspirations dibuat oleh tugas Aspirasi; sebelum itu dianggap 0.
                    'jumlahModerasi' => Schema::hasTable('aspirations')
                        ? DB::table('aspirations')
                            ->where('moderation_status', 'ditandai')
                            ->when(Schema::hasTable('reports'), fn ($q) => $q->orWhereExists(
                                fn ($sub) => $sub->selectRaw('1')->from('reports')->whereColumn('reports.aspiration_id', 'aspirations.id')
                            ))
                            ->count()
                        : 0,
                ]);
            }
        });
    }
}
