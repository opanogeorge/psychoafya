<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\User;
use App\Services\MailSettings;
use App\Support\Permissions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadSiteSettings();
        $this->definePermissions();
        $this->applyRegionalSettings();
        MailSettings::apply();
    }

    /**
     * Overlay values saved in Admin → Settings on top of config/psychoafia.php,
     * so every view can keep using config('psychoafia.…').
     */
    private function loadSiteSettings(): void
    {
        try {
            foreach (Setting::allCached() as $key => $value) {
                if ($value !== null) {
                    config(["psychoafia.{$key}" => $value]);
                }
            }
        } catch (\Throwable) {
            // Settings table not migrated yet – fall back to the config file.
        }
    }

    /**
     * Each permission becomes a Gate, so routes can use ->middleware('can:appointments.view')
     * and views can use @can('appointments.manage').
     */
    private function definePermissions(): void
    {
        Gate::before(fn (User $user) => $user->isSuperAdmin() && $user->isActive() ? true : null);

        foreach (Permissions::all() as $permission) {
            Gate::define($permission, fn (User $user) => $user->isActive() && $user->hasPermission($permission));
        }
    }

    private function applyRegionalSettings(): void
    {
        $tz = config('psychoafia.timezone');

        if ($tz && in_array($tz, timezone_identifiers_list(), true)) {
            config(['app.timezone' => $tz]);
            date_default_timezone_set($tz);
        }
    }
}
