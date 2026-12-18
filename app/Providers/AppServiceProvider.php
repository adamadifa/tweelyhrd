<?php

namespace App\Providers;

use App\Models\PengaturanPerusahaan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (
            request()->isSecure()
            || request()->header('x-forwarded-proto') === 'https'
            || str_starts_with((string) config('app.url'), 'https://')
        ) {
            URL::forceScheme('https');
        }

        Gate::before(function ($user, $ability) {
            return method_exists($user, 'hasRole') && $user->hasRole('Super Admin') ? true : null;
        });

        $setting = null;
        try {
            if (Schema::hasTable('pengaturan_perusahaan')) {
                $setting = PengaturanPerusahaan::first();
            }
        } catch (\Throwable $e) {
            $setting = null;
        }

        if (!$setting) {
            $setting = (object) [
                'nama_aplikasi' => 'Tweely HRD',
                'nama_perusahaan' => 'Tweelyforbag',
                'theme_color_1' => '#C2185B',
                'theme_color_2' => '#880E4F',
                'bg_admin_status' => 0,
                'bg_admin_overlay' => 'soft',
                'bg_admin_opacity' => 18,
                'logo' => null,
            ];
        }

        $t = [
            'primary' => $setting->theme_color_1 ?? '#C2185B',
            'primary_light' => $setting->theme_color_2 ?? '#880E4F',
            'bg_body' => '#f8fafc',
        ];

        View::share('general_setting', $setting);
        View::share('t', $t);
        View::share('isDark', false);
    }
}
